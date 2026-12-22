<?php

namespace Tests\Feature;

use App\Actions\AlurPermohonan;
use App\Enums\StatusPermohonan as S;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class TugasOtomatisTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    protected function setUp(): void
    {
        parent::setUp();
        config(['plotting.auto_tugas' => true]); // di phpunit.xml dimatikan supaya tes lama tidak berubah
    }

    public function test_satu_petugas_aktif_otomatis_ditugaskan(): void
    {
        $w = $this->wilayah('W01');
        $petugas = $this->user('PETUGAS', $w);
        $this->user('PETUGAS', $w, aktif: false);            // nonaktif tidak dihitung
        $this->user('PETUGAS', $this->wilayah('W02'));       // wilayah lain tidak dihitung

        $p = $this->ajukan($w);

        $this->assertSame(S::Ditugaskan, $p->status);
        $this->assertSame($petugas->id, $p->petugas_id);
        $this->assertNotNull($p->ditugaskan_at);
        $this->assertSame(2, $p->riwayat()->count());
        $this->assertSame('Sistem', $p->riwayat()->first()->aktor);
    }

    public function test_dua_petugas_dibagi_rata(): void
    {
        $w = $this->wilayah('W01');
        $a = $this->user('PETUGAS', $w);
        $b = $this->user('PETUGAS', $w);
        $nonaktif = $this->user('PETUGAS', $w, aktif: false);

        foreach (range(1, 4) as $i) {
            $this->ajukan($w);
        }

        $this->assertSame(2, $a->tugas()->count());
        $this->assertSame(2, $b->tugas()->count());
        $this->assertSame(0, $nonaktif->tugas()->count());
    }

    public function test_petugas_yang_lebih_ringan_dapat_berkas_berikutnya(): void
    {
        $w = $this->wilayah('W01');
        $a = $this->user('PETUGAS', $w);
        $b = $this->user('PETUGAS', $w);

        // paksa a memegang 3 berkas aktif, b tidak punya
        foreach (range(1, 3) as $i) {
            $this->ajukan($w)->forceFill(['petugas_id' => $a->id])->save();
        }
        $this->assertSame(3, $a->tugas()->count());
        $this->assertSame(0, $b->tugas()->count());

        $baru = $this->ajukan($w);

        $this->assertSame($b->id, $baru->petugas_id);
    }

    public function test_tanpa_petugas_aktif_tetap_menunggu_koordinator(): void
    {
        $p = $this->ajukan($this->wilayah('W03'));

        $this->assertSame(S::Baru, $p->status);
        $this->assertNull($p->petugas_id);
    }

    public function test_koordinator_masih_bisa_mengganti_petugas(): void
    {
        $w = $this->wilayah('W01');
        $koor = $this->user('KOORDINATOR', $w);
        $this->user('PETUGAS', $w);
        $p = $this->ajukan($w);
        $baru = $this->user('PETUGAS', $w);

        app(AlurPermohonan::class)->tugaskan($p, $koor, $baru->id);

        $this->assertSame($baru->id, $p->fresh()->petugas_id);
    }
}
