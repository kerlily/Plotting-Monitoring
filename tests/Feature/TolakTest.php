<?php

namespace Tests\Feature;

use App\Actions\AlurPermohonan;
use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class TolakTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private AlurPermohonan $alur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alur = app(AlurPermohonan::class);
    }

    /** @return array{0: \App\Models\Wilayah, 1: \App\Models\User, 2: \App\Models\User} */
    private function tim(string $kode = 'W01'): array
    {
        $w = $this->wilayah($kode);

        return [$w, $this->user('KOORDINATOR', $w), $this->user('PETUGAS', $w)];
    }

    /** Ajukan lalu bawa sampai berstatus Dikerjakan. */
    private function dikerjakan($w, $koor, $petugas, array $ubah = []): Permohonan
    {
        $p = $this->ajukan($w, $ubah);
        $this->alur->tugaskan($p, $koor, $petugas->id);
        $this->alur->mulai($p, $petugas);

        return $p->fresh();
    }

    public function test_petugas_menolak_langsung_selesai_dengan_alasan(): void
    {
        [$w, $koor, $petugas] = $this->tim();
        $p = $this->dikerjakan($w, $koor, $petugas);

        $this->alur->tolak($p, $petugas, '  Koordinat berada di luar desa pemohon  ');
        $p->refresh();

        $this->assertSame(S::Selesai, $p->status);
        $this->assertSame(Permohonan::HASIL_TOLAK, $p->hasil_validasi);
        $this->assertSame('Koordinat berada di luar desa pemohon', $p->deskripsi_hasil);
        $this->assertNotNull($p->selesai_at);
        $this->assertNull($p->disetujui_oleh); // tanpa koordinator
        $this->assertTrue($p->ditolak());
        $this->assertSame(S::Selesai, $p->riwayat()->first()->status);
    }

    public function test_alasan_wajib_dan_status_tidak_berubah_kalau_kosong(): void
    {
        [$w, $koor, $petugas] = $this->tim();
        $p = $this->dikerjakan($w, $koor, $petugas);

        try {
            $this->alur->tolak($p, $petugas, '  ');
            $this->fail('Alasan kosong seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame(S::Dikerjakan, $p->fresh()->status);
        }
    }

    public function test_hanya_petugas_berkas_yang_sedang_dikerjakan_boleh_menolak(): void
    {
        [$w, $koor, $petugas] = $this->tim();
        $lain = $this->user('PETUGAS', $w);
        $p = $this->ajukan($w);

        $this->alur->tugaskan($p, $koor, $petugas->id);
        $this->assertFalse($petugas->can('tolak', $p->fresh())); // belum mulai

        $this->alur->mulai($p, $petugas);
        $p->refresh();

        $this->assertTrue($petugas->can('tolak', $p));
        $this->assertFalse($lain->can('tolak', $p));  // petugas lain
        $this->assertFalse($koor->can('tolak', $p));  // koordinator tidak menolak lewat jalur ini

        $this->expectException(AuthorizationException::class);
        $this->alur->tolak($p, $koor, 'Coba menolak sebagai koordinator');
    }

    public function test_penolakan_mengembalikan_kuota_dan_hak_boleh_diajukan_lagi(): void
    {
        [$w, $koor, $petugas] = $this->tim();
        $w->update(['kuota_aktif' => 1]);

        $p = $this->dikerjakan($w, $koor, $petugas, ['nomor_hak' => '00123']);
        $this->alur->tolak($p, $petugas, 'Surat ukur tidak terbaca jelas');

        // slot kembali, dan hak yang sama boleh diajukan ulang
        $this->ajukan($w, ['nomor_hak' => '00123']);

        // kuota 1 terisi lagi, jadi yang berikutnya penuh
        try {
            $this->ajukan($w);
            $this->fail('Kuota seharusnya penuh lagi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('wilayah_id', $e->errors());
        }
    }
}
