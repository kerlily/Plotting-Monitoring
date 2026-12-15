<?php

namespace Tests\Feature;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class KuotaDanDuplikatTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    public function test_kuota_harian_tidak_terbuka_karena_selesai_dan_reset_besok(): void
    {
        $w1 = $this->wilayah('W01');
        $w1->update(['kuota_aktif' => 2]);

        $pertama = $this->ajukan($w1);
        $this->ajukan($w1);
        $pertama->forceFill(['status' => S::Selesai])->save(); // selesai tidak membuka slot

        try {
            $this->ajukan($w1);
            $this->fail('Pengajuan ke-3 hari ini seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('wilayah_id', $e->errors());
        }

        $this->ajukan($this->wilayah('W02')); // wilayah lain tidak terpengaruh

        $this->travel(1)->day(); // besok kuota reset
        $this->ajukan($w1);
        $this->assertSame(4, Permohonan::count());
    }

    public function test_hak_yang_sama_ditolak_selama_masih_aktif(): void
    {
        $w = $this->wilayah('W01');
        $p = $this->ajukan($w, ['nomor_hak' => '00123']);

        try {
            $this->ajukan($w, ['nomor_hak' => '00123']);
            $this->fail('Hak yang sama seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nomor_hak', $e->errors());
        }

        // beda jenis hak, beda desa, dan beda nomor tetap boleh
        $this->ajukan($w, ['nomor_hak' => '00123', 'jenis_hak' => 'Hak Pakai']);
        $this->ajukan($w, ['nomor_hak' => '00123'], 'DESA LAIN');
        $this->ajukan($w, ['nomor_hak' => '00124']);

        // setelah selesai, hak yang sama boleh diajukan lagi
        $p->forceFill(['status' => S::Selesai])->save();
        $this->ajukan($w, ['nomor_hak' => '00123']);

        $this->assertSame(5, Permohonan::count());
    }

    public function test_nomor_berkas_berurutan(): void
    {
        $w = $this->wilayah('W01');
        $tahun = now()->year;

        $this->assertSame("PLOT/00001/{$tahun}", $this->ajukan($w)->nomor_berkas);
        $this->assertSame("PLOT/00002/{$tahun}", $this->ajukan($this->wilayah('W02'))->nomor_berkas);
    }
}
