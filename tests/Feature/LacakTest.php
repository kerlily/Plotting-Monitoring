<?php

namespace Tests\Feature;

use App\Actions\AlurPermohonan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class LacakTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private const GAGAL = 'Nomor berkas atau 4 digit terakhir nomor WA tidak cocok.';

    private function lacak(string $nomor, string $kode)
    {
        return $this->post(route('lacak.cari'), ['nomor_berkas' => $nomor, 'kode' => $kode]);
    }

    public function test_kode_benar_menampilkan_status_tanpa_data_pribadi(): void
    {
        $p = $this->ajukan($this->wilayah('W01'), ['nomor_wa' => '6281234567890', 'nama_pemohon' => 'Budi Rahasia']);

        $res = $this->lacak(strtolower($p->nomor_berkas), '7890'); // huruf kecil pun diterima

        $res->assertOk()->assertSee($p->nomor_berkas)->assertSee('Permohonan diterima')
            ->assertDontSee('Budi Rahasia')->assertDontSee('6281234567890')->assertDontSee('Unduh');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
    }

    public function test_salah_kode_dan_nomor_tidak_ada_memberi_pesan_yang_sama(): void
    {
        $p = $this->ajukan($this->wilayah('W01'), ['nomor_wa' => '6281234567890']);

        $this->lacak($p->nomor_berkas, '0000')->assertSessionHasErrors(['umum' => self::GAGAL]);
        $this->lacak('PLOT/99999/2026', '7890')->assertSessionHasErrors(['umum' => self::GAGAL]);
        $this->lacak('bukan nomor', '7890')->assertSessionHasErrors(['umum' => self::GAGAL]);
    }

    public function test_dikunci_setelah_10_tebakan_salah_walau_kode_benar(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // batas per IP tidak ikut diuji di sini
        $p = $this->ajukan($this->wilayah('W01'), ['nomor_wa' => '6281234567890']);

        foreach (range(1, 10) as $i) {
            $this->lacak($p->nomor_berkas, str_pad((string) $i, 4, '0', STR_PAD_LEFT))
                ->assertSessionHasErrors(['umum' => self::GAGAL]);
        }

        $this->lacak($p->nomor_berkas, '7890')
            ->assertSessionHasErrors('umum')
            ->assertSessionMissing('errors.umum.0', self::GAGAL);
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('umum'));
    }

    public function test_revisi_dan_catatan_internal_tidak_bocor(): void
    {
        $w = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w);
        $petugas = $this->user('PETUGAS', $w);
        $p = $this->ajukan($w, ['nomor_wa' => '6281234567890']);

        $alur = app(AlurPermohonan::class);
        $alur->tugaskan($p, $koor, $petugas->id);
        $alur->mulai($p, $petugas);
        $alur->serahkan($p, $petugas, ['hasil_validasi' => 'Tumpang Tindih']);
        $alur->mintaRevisi($p, $koor, 'RAHASIA-CATATAN-REVISI');

        $this->lacak($p->nomor_berkas, '7890')->assertOk()
            ->assertSee('Sedang dikerjakan petugas pemetaan')
            ->assertDontSee('RAHASIA-CATATAN-REVISI')
            ->assertDontSee('Revisi')->assertDontSee($petugas->name)->assertDontSee($koor->name);
    }

    public function test_selesai_meminta_pemohon_datang_ke_kantor(): void
    {
        $w = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w);
        $petugas = $this->user('PETUGAS', $w);
        $p = $this->ajukan($w, ['nomor_wa' => '6281234567890']);

        $alur = app(AlurPermohonan::class);
        $alur->tugaskan($p, $koor, $petugas->id);
        $alur->mulai($p, $petugas);
        $alur->serahkan($p, $petugas, ['hasil_validasi' => 'Tumpang Tindih']);
        $alur->setujui($p, $koor);

        $this->lacak($p->nomor_berkas, '7890')->assertOk()
            ->assertSee('Berkas selesai')->assertSee('datang ke Kantor Pertanahan');
    }

    public function test_halaman_form_terbuka_tanpa_login(): void
    {
        $this->get(route('lacak'))->assertOk();
    }
}
