<?php

namespace Tests\Feature;

use App\Filament\Resources\Permohonan\Pages\ListPermohonan;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class CariPermohonanTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_cari_berdasarkan_nama_kuasa_desa_dan_kecamatan(): void
    {
        $w = $this->wilayah('W01');
        $a = $this->ajukan($w, ['nama_kuasa' => 'Notaris Sulastri'], 'DESA ALPHA');
        $b = $this->ajukan($w, ['nama_kuasa' => 'Notaris Budi'], 'DESA BETA');
        $this->actingAs($this->user('ADMIN'));

        Livewire::test(ListPermohonan::class)
            ->searchTable('Sulastri')
            ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b])
            ->searchTable('BETA')
            ->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a])
            ->searchTable('KEC W01')
            ->assertCanSeeTableRecords([$a, $b]);
    }

    public function test_filter_jenis_hak(): void
    {
        $w = $this->wilayah('W01');
        $pakai = $this->ajukan($w, ['jenis_hak' => 'Hak Pakai'], 'DESA ALPHA');
        $milik = $this->ajukan($w, [], 'DESA BETA');
        $this->actingAs($this->user('ADMIN'));

        Livewire::test(ListPermohonan::class)
            ->filterTable('jenis_hak', 'Hak Pakai')
            ->assertCanSeeTableRecords([$pakai])->assertCanNotSeeTableRecords([$milik]);
    }

    public function test_filter_kecamatan(): void
    {
        $a = $this->ajukan($this->wilayah('W01'), [], 'DESA ALPHA');
        $b = $this->ajukan($this->wilayah('W02'), [], 'DESA BETA'); // kecamatan lain
        $this->actingAs($this->user('ADMIN'));

        Livewire::test(ListPermohonan::class)
            ->filterTable('lokasi', ['kecamatan_id' => $a->kecamatan_id])
            ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
    }
}
