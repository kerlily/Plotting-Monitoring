<?php

namespace Tests\Feature;

use App\Actions\AlurPermohonan;
use App\Enums\StatusPermohonan as S;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class AlurDanAksesTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private AlurPermohonan $alur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alur = app(AlurPermohonan::class);
    }

    private function assertDitolak(callable $aksi): void
    {
        try {
            $aksi();
        } catch (AuthorizationException) {
            $this->assertTrue(true);

            return;
        }
        $this->fail('Seharusnya ditolak oleh policy.');
    }

    public function test_alur_lengkap_dengan_revisi(): void
    {
        $w1 = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w1);
        $petugas = $this->user('PETUGAS', $w1);
        $p = $this->ajukan($w1);

        $this->assertSame(S::Baru, $p->status);

        $this->alur->tugaskan($p, $koor, $petugas->id);
        $p->refresh();
        $this->assertSame(S::Ditugaskan, $p->status);
        $this->assertSame($petugas->id, $p->petugas_id);
        $this->assertSame('Ditugaskan ke ' . $petugas->name, $p->riwayat()->first()->catatan);

        $this->alur->mulai($p, $petugas);
        $this->alur->serahkan($p, $petugas, [
            'hasil_validasi' => 'Tidak Dapat Diproses',
            'deskripsi_hasil' => 'Koordinat tidak sesuai',
        ]);
        $this->assertSame(S::Diperiksa, $p->fresh()->status);

        $this->alur->mintaRevisi($p, $koor, 'Koordinat tidak sesuai, cek ulang');
        $this->assertSame(S::Revisi, $p->fresh()->status);

        $this->alur->mulai($p, $petugas);
        $this->alur->serahkan($p, $petugas, [
            'hasil_validasi' => 'Tidak Dapat Diproses',
            'deskripsi_hasil' => 'Sudah diperbaiki',
        ]);

        $this->alur->setujui($p, $koor, 'Sudah benar');
        $p->refresh();

        $this->assertSame(S::Selesai, $p->status);
        $this->assertNotNull($p->selesai_at);
        $this->assertSame($koor->id, $p->disetujui_oleh);
        // Baru, tugaskan, mulai, serahkan, revisi, mulai, serahkan, setujui
        $this->assertSame(8, $p->riwayat()->count());
    }

    public function test_petugas_wilayah_lain_tidak_bisa_ditugaskan(): void
    {
        $w1 = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w1);
        $luar = $this->user('PETUGAS', $this->wilayah('W02'));
        $p = $this->ajukan($w1);

        try {
            $this->alur->tugaskan($p, $koor, $luar->id);
            $this->fail('Petugas wilayah lain seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertNull($p->fresh()->petugas_id);
            $this->assertSame(S::Baru, $p->fresh()->status);
        }
    }

    public function test_urutan_status_tidak_bisa_dilompati(): void
    {
        $w1 = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w1);
        $petugas = $this->user('PETUGAS', $w1);
        $lain = $this->user('PETUGAS', $w1);
        $p = $this->ajukan($w1);

        $this->alur->tugaskan($p, $koor, $petugas->id);

        $this->assertDitolak(fn () => $this->alur->serahkan($p, $petugas, [
            'hasil_validasi' => 'Tidak Dapat Diproses',
            'deskripsi_hasil' => 'Koordinat tidak sesuai',
        ])); // belum mulai
        $this->assertDitolak(fn () => $this->alur->setujui($p, $koor));                       // belum diserahkan
        $this->assertDitolak(fn () => $this->alur->mintaRevisi($p, $koor, 'Catatan revisi')); // belum diserahkan
        $this->assertDitolak(fn () => $this->alur->mulai($p, $lain));                         // bukan petugas berkas ini

        $this->assertSame(S::Ditugaskan, $p->fresh()->status);
    }

    public function test_hanya_koordinator_wilayah_yang_menugaskan(): void
    {
        $w1 = $this->wilayah('W01');
        $w2 = $this->wilayah('W02');
        $petugas = $this->user('PETUGAS', $w1);
        $p = $this->ajukan($w1);

        $this->assertDitolak(fn () => $this->alur->tugaskan($p, $this->user('KOORDINATOR', $w2), $petugas->id));
        $this->assertDitolak(fn () => $this->alur->tugaskan($p, $this->user('KASI', $w1), $petugas->id));
        $this->assertDitolak(fn () => $this->alur->tugaskan($p, $this->user('ADMIN'), $petugas->id));
        $this->assertDitolak(fn () => $this->alur->tugaskan($p, $petugas, $petugas->id));

        $this->assertNull($p->fresh()->petugas_id);
    }

    public function test_petugas_nonaktif_tidak_bisa_ditugaskan(): void
    {
        $w1 = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w1);
        $nonaktif = $this->user('PETUGAS', $w1, aktif: false);
        $p = $this->ajukan($w1);

        $this->expectException(ValidationException::class);
        $this->alur->tugaskan($p, $koor, $nonaktif->id);
    }

    public function test_siapa_boleh_melihat_berkas(): void
    {
        $w1 = $this->wilayah('W01');
        $w2 = $this->wilayah('W02');
        $koor = $this->user('KOORDINATOR', $w1);
        $petugas = $this->user('PETUGAS', $w1);
        $p = $this->ajukan($w1);
        $this->alur->tugaskan($p, $koor, $petugas->id);
        $p->refresh();

        $this->assertTrue($this->user('ADMIN')->can('view', $p));
        $this->assertTrue($koor->can('view', $p));
        $this->assertTrue($this->user('KASI', $w1)->can('view', $p));
        $this->assertTrue($petugas->can('view', $p));

        $this->assertFalse($this->user('KOORDINATOR', $w2)->can('view', $p));
        $this->assertFalse($this->user('KASI', $w2)->can('view', $p));
        $this->assertFalse($this->user('PETUGAS', $w1)->can('view', $p)); // petugas lain, wilayah sama
    }

    public function test_unduh_lampiran_dijaga_login_dan_hak_akses(): void
    {
        $w1 = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w1);
        $petugas = $this->user('PETUGAS', $w1);
        $lain = $this->user('PETUGAS', $w1);
        $p = $this->ajukan($w1);
        $this->alur->tugaskan($p, $koor, $petugas->id);
        $lampiran = $p->lampiran()->firstOrFail();

        $this->get(route('lampiran.unduh', $lampiran))->assertRedirect();                  // tamu
        $this->actingAs($lain)->get(route('lampiran.unduh', $lampiran))->assertForbidden(); // petugas lain
        $this->actingAs($petugas)->get(route('lampiran.unduh', $lampiran))->assertOk();
        $this->actingAs($koor)->get(route('lampiran.unduh', $lampiran))->assertOk();
    }
}
