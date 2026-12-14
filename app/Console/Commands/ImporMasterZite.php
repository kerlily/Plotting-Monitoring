<?php

namespace App\Console\Commands;

use App\Models\HariLibur;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImporMasterZite extends Command
{
    protected $signature = 'plotting:impor-master-zite
        {--koordinator= : Path CSV Koordinator}
        {--petugas= : Path CSV Petugas Pemetaan}
        {--libur= : Path CSV Hari Libur}
        {--uji : Hanya periksa data, tidak menyimpan apa pun}';

    protected $description = 'Impor akun koordinator, petugas, dan hari libur dari export CSV Zite';

    public function handle(): int
    {
        if (! $this->option('koordinator') && ! $this->option('petugas') && ! $this->option('libur')) {
            $this->error('Isi minimal satu: --koordinator=, --petugas=, atau --libur=');

            return self::FAILURE;
        }

        $wilayah = Wilayah::pluck('id', 'kode');
        $akun = [];
        $libur = [];
        $error = [];

        foreach (['koordinator' => 'KOORDINATOR', 'petugas' => 'PETUGAS'] as $opsi => $role) {
            if (! $this->option($opsi)) {
                continue;
            }
            $baris = $this->baca($this->option($opsi), $opsi === 'petugas'
                ? ['Nama Petugas', 'Wilayah', 'NIP'] : ['Nama', 'Wilayah', 'NIP']);
            if ($baris === null) {
                return self::FAILURE;
            }

            foreach ($baris as $no => $r) {
                $nama = mb_strtoupper(trim($r['Nama Petugas'] ?? $r['Nama']));
                $nip = preg_replace('/\D/', '', $r['NIP']);
                $kodeW = 'W' . str_pad(preg_replace('/\D/', '', $r['Wilayah']), 2, '0', STR_PAD_LEFT);
                $email = mb_strtolower(trim($r['Email'] ?? '')) ?: null;
                $label = "{$role} data ke-{$no} ({$nama})";

                if ($nama === '') $error[] = "{$label}: nama kosong";
                if (! preg_match('/^\d{1,20}$/', $nip)) $error[] = "{$label}: NIP '{$r['NIP']}' tidak valid";
                if (! isset($wilayah[$kodeW])) $error[] = "{$label}: wilayah '{$r['Wilayah']}' tidak dikenal";
                if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) $error[] = "{$label}: email '{$email}' tidak valid";

                $aktif = strtolower(trim($r['Aktif'] ?? 'true')) !== 'false';
                $akun[] = [
                    'nip' => $nip, 'name' => $nama, 'email' => $email, 'role' => $role,
                    'wilayah_id' => $wilayah[$kodeW] ?? null, 'is_active' => $aktif,
                    'awal' => trim($r['Password Awal'] ?? ''),
                ];
            }
        }

        // NIP dan email tidak boleh dobel di dalam CSV
        foreach (['nip', 'email'] as $k) {
            $nilai = array_filter(array_column($akun, $k));
            foreach (array_count_values($nilai) as $v => $n) {
                if ($n > 1) $error[] = "{$k} '{$v}' muncul {$n} kali di CSV";
            }
        }

        if ($this->option('libur')) {
            $baris = $this->baca($this->option('libur'), ['Tanggal', 'Keterangan']);
            if ($baris === null) {
                return self::FAILURE;
            }
            foreach ($baris as $no => $r) {
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($r['Tanggal'])) || ! checkdate((int) substr($r['Tanggal'], 5, 2), (int) substr($r['Tanggal'], 8, 2), (int) substr($r['Tanggal'], 0, 4))) {
                    $error[] = "Hari libur data ke-{$no}: tanggal '{$r['Tanggal']}' tidak valid";
                    continue;
                }
                $libur[trim($r['Tanggal'])] = trim($r['Keterangan']) ?: null;
            }
        }

        if ($error) {
            foreach ($error as $e) $this->error($e);
            $this->error('Tidak ada yang disimpan. Perbaiki CSV lalu jalankan ulang.');

            return self::FAILURE;
        }

        $uji = (bool) $this->option('uji');
        $baru = [];
        $dilewati = 0;

        DB::beginTransaction();
        try {
            foreach ($akun as $a) {
                if (User::where('nip', $a['nip'])->exists()) {
                    $this->line("Dilewati, NIP {$a['nip']} sudah ada: {$a['name']}");
                    $dilewati++;
                    continue;
                }
                if ($a['email'] && User::where('email', $a['email'])->exists()) {
                    $this->warn("{$a['name']}: email {$a['email']} sudah dipakai akun lain, email dikosongkan");
                    $a['email'] = null;
                }

                $pakaiAwal = $a['awal'] !== '';
                $password = $pakaiAwal ? $a['awal'] : Str::password(12, symbols: false);

                User::create([
                    'nip' => $a['nip'], 'name' => $a['name'], 'email' => $a['email'], 'password' => $password,
                    'role' => $a['role'], 'wilayah_id' => $a['wilayah_id'], 'is_active' => $a['is_active'],
                ]);
                $baru[] = [$a['role'], $a['name'], $a['nip'], $password, $pakaiAwal ? 'password awal Zite' : 'ACAK BARU'];
            }

            $liburBaru = 0;
            foreach ($libur as $tanggal => $ket) {
                if (HariLibur::whereDate('tanggal', $tanggal)->exists()) {
                    continue;
                }
                HariLibur::create(['tanggal' => $tanggal, 'keterangan' => $ket]);
                $liburBaru++;
            }

            $uji ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($baru) {
            $this->table(['Role', 'Nama', 'NIP (username)', 'Password', 'Asal'], $baru);
        }
        $this->info(($uji ? '[UJI, tidak disimpan] ' : '') . 'Akun baru: ' . count($baru) . ", dilewati: {$dilewati}, hari libur baru: " . ($liburBaru ?? 0));
        if ($baru && ! $uji) {
            $this->warn('Password acak hanya tampil sekali ini. Catat dan bagikan ke pemiliknya.');
        }

        return self::SUCCESS;
    }

    private function baca(string $file, array $wajib): ?array
    {
        if (! is_file($file)) {
            $this->error("File {$file} tidak ditemukan.");

            return null;
        }

        $f = fopen($file, 'r');
        $header = fgetcsv($f, null, ',', '"', '') ?: [];
        if ($header) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }
        if ($kurang = array_diff($wajib, $header)) {
            fclose($f);
            $this->error("Kolom tidak ditemukan di {$file}: " . implode(', ', $kurang));

            return null;
        }

        $baris = [];
        $no = 0;
        while (($row = fgetcsv($f, null, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $baris[++$no] = array_combine($header, array_slice(array_pad($row, count($header), ''), 0, count($header)));
        }
        fclose($f);

        return $baris;
    }
}
