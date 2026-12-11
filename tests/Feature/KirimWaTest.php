<?php

namespace Tests\Feature;

use App\Enums\StatusPermohonan as S;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Permohonan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KirimWaTest extends TestCase
{
    use RefreshDatabase;

    private function siapkan(S $status = S::Selesai, string $hasil = 'Valid Tekstual dan Spasial'): array
    {
        $w = Wilayah::where('kode', 'W01')->firstOrFail();
        $kec = Kecamatan::create(['wilayah_id' => $w->id, 'nama' => 'BANYUPUTIH']);
        $desa = Desa::create(['kecamatan_id' => $kec->id, 'kode' => '11321501', 'nama' => 'BANYUPUTIH']);

        $buat = fn (string $nip, string $role) => User::create([
            'nip' => $nip, 'name' => "U {$nip}", 'password' => 'rahasia-12345',
            'role' => $role, 'wilayah_id' => $w->id, 'is_active' => true,
        ]);
        $koor = $buat('100', 'KOORDINATOR');
        $petugas = $buat('200', 'PETUGAS');
        $lain = $buat('300', 'PETUGAS');

        $p = new Permohonan([
            'nomor_berkas' => 'PLOT/00001/2026', 'tahun' => 2026, 'nomor_urut' => 1,
            'nama_pemohon' => 'Budi', 'nama_kuasa' => 'Notaris A', 'nomor_wa' => '6281234567890',
            'wilayah_id' => $w->id, 'kecamatan_id' => $kec->id, 'desa_id' => $desa->id,
            'jenis_hak' => 'Hak Milik', 'nomor_hak' => '00123', 'nomor_su' => '00456',
            'tahun_su' => 2020, 'keperluan' => 'Jual Beli',
        ]);
        $p->forceFill(['status' => $status, 'petugas_id' => $petugas->id, 'hasil_validasi' => $hasil])->save();

        return compact('koor', 'petugas', 'lain', 'p');
    }

    public function test_koordinator_diarahkan_ke_wa_dan_tercatat(): void
    {
        ['koor' => $koor, 'p' => $p] = $this->siapkan();

        $res = $this->actingAs($koor)->get(route('wa.kirim', $p));

        $res->assertRedirectContains('https://wa.me/6281234567890?text=');
        parse_str((string) parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertStringContainsString('PLOT/00001/2026', $q['text']);
        $this->assertStringContainsString('SELESAI', $q['text']);
        $this->assertNotNull($p->fresh()->notif_wa_at);
        $this->assertSame(1, $p->riwayat()->count());
    }

    public function test_hasil_tidak_dapat_diproses_memakai_template_lain(): void
    {
        ['petugas' => $petugas, 'p' => $p] = $this->siapkan(hasil: 'Tumpang Tindih');

        $res = $this->actingAs($petugas)->get(route('wa.kirim', $p));

        parse_str((string) parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertStringContainsString('TIDAK DAPAT DIPROSES', $q['text']);
    }

    public function test_petugas_lain_ditolak(): void
    {
        ['lain' => $lain, 'p' => $p] = $this->siapkan();

        $this->actingAs($lain)->get(route('wa.kirim', $p))->assertForbidden();
        $this->assertNull($p->fresh()->notif_wa_at);
    }

    public function test_berkas_belum_selesai_ditolak(): void
    {
        ['koor' => $koor, 'p' => $p] = $this->siapkan(S::Diperiksa);

        $this->actingAs($koor)->get(route('wa.kirim', $p))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        ['p' => $p] = $this->siapkan();

        $this->get(route('wa.kirim', $p))->assertRedirect();
    }
}
