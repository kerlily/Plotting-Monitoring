<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class KecamatanSeeder extends Seeder
{
    private const PETA = [
        'W01' => ['BANYUPUTIH', 'GRINGSING', 'REBAN'],
        'W02' => ['BAWANG', 'TERSONO', 'LIMPUNG'],
        'W03' => ['BLADO', 'TULIS', 'SUBAH'],
        'W04' => ['BANDAR', 'KANDEMAN'],
        'W05' => ['WARUNGASEM', 'WONOTUNGGAL'],
        'W06' => ['BATANG', 'PECALUNGAN'],
    ];

    public function run(): void
    {
        $wilayah = Wilayah::pluck('id', 'kode');

        foreach (self::PETA as $kode => $daftar) {
            if (! isset($wilayah[$kode])) {
                $this->command->error("Wilayah {$kode} tidak ada, jalankan migrate dulu.");
                return;
            }
            foreach ($daftar as $nama) {
                Kecamatan::updateOrCreate(['nama' => $nama], ['wilayah_id' => $wilayah[$kode]]);
            }
        }

        $this->command->info('Kecamatan: ' . Kecamatan::count());
    }
}
