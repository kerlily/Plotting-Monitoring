<?php

namespace Database\Seeders;

use App\Models\Desa;
use App\Models\Kecamatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DesaSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('data/desa.csv');
        if (! is_file($file)) {
            $this->command->warn('database/data/desa.csv belum ada, desa dilewati.');
            return;
        }

        $baris = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $baris[0] = preg_replace('/^\xEF\xBB\xBF/', '', $baris[0]);          // buang BOM Excel
        $sep = str_contains($baris[0], ';') && ! str_contains($baris[0], ',') ? ';' : ',';
        array_shift($baris);                                                  // buang header

        $kecamatan = Kecamatan::pluck('id', 'nama');
        $rows = [];
        $error = [];
        $sudah = [];

        foreach ($baris as $i => $line) {
            $no = $i + 2;
            [$kode, $kec, $nama] = array_map('trim', str_getcsv($line, $sep) + [null, null, null]);
            $kec = mb_strtoupper((string) $kec);
            $nama = mb_strtoupper((string) $nama);

            if (! preg_match('/^\d{6,20}$/', (string) $kode)) { $error[] = "Baris {$no}: kode '{$kode}' tidak valid"; continue; }
            if (! isset($kecamatan[$kec]))                 { $error[] = "Baris {$no}: kecamatan '{$kec}' tidak dikenal"; continue; }
            if ($nama === '')                              { $error[] = "Baris {$no}: nama desa kosong"; continue; }
            if (isset($sudah["k:$kode"]))                  { $error[] = "Baris {$no}: kode {$kode} dobel"; continue; }
            if (isset($sudah["n:$kec|$nama"]))             { $error[] = "Baris {$no}: desa {$nama} dobel di {$kec}"; continue; }

            $sudah["k:$kode"] = $sudah["n:$kec|$nama"] = true;
            $rows[] = ['kode' => $kode, 'kecamatan_id' => $kecamatan[$kec], 'nama' => $nama];
        }

        // semua atau tidak sama sekali: data master jangan setengah masuk
        if ($error) {
            foreach ($error as $e) $this->command->error($e);
            $this->command->error('Desa TIDAK disimpan. Perbaiki CSV lalu jalankan ulang.');
            return;
        }

        DB::transaction(fn () => Desa::upsert($rows, ['kode'], ['kecamatan_id', 'nama']));
        $this->command->info('Desa tersimpan: ' . count($rows) . ' (total di DB: ' . Desa::count() . ')');
    }
}
