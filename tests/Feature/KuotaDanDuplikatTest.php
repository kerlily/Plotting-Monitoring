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

    public function test_antrean_penuh_ditolak_dan_slot_terbuka_setelah_selesai(): void
    {
        $w1 = $this->wilayah('W01');
        $w1->update(['kuota_aktif' => 2]);

        $pertama = $this->ajukan($w1);
        $this->ajukan($w1);

        try {
            $this->ajukan($w1);
            $this->fail('Pengajuan ke-3 seharusnya ditolak karena antrean penuh.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('wilayah_id', $e->errors());
        }
        $this->assertSame(2, Permohonan::count());

        // wilayah lain tidak terpengaruh
        $this->ajukan($this->wilayah('W02'));
        $this->assertSame(3, Permohonan::count());

        // satu berkas selesai, slot terbuka lagi
        $pertama->forceFill(['status' => S::Selesai])->save();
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
