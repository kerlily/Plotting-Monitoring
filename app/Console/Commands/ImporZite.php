<?php

namespace App\Console\Commands;

use App\Enums\StatusPermohonan as S;
use App\Models\Desa;
use App\Models\Permohonan;
use App\Models\RiwayatPermohonan;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\NamaFile;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImporZite extends Command
{
    protected $signature = 'plotting:impor-zite
        {csv : Path file CSV Permohonan Plotting hasil export Zite}
        {--riwayat= : Path CSV Riwayat Permohonan dari Zite (opsional; kalau ada, riwayat asli yang dipakai)}
        {--uji : Hanya periksa data, tidak menyimpan dan tidak mengunduh apa pun}';

    protected $description = 'Impor permohonan dari export CSV Zite, lampiran ikut diunduh ke server';

    private const HOST = 'uploads.zite.com';

    private const STATUS = [
        'BARU' => S::Baru,
        'DITUGASKAN' => S::Ditugaskan,
        'DIKERJAKAN' => S::Dikerjakan,
        'DIPERIKSA KOORDINATOR' => S::Diperiksa,
        'DIPERIKSA' => S::Diperiksa,
        'PERBAIKAN' => S::Revisi,
        'REVISI' => S::Revisi,
        'SELESAI' => S::Selesai,
    ];

    private const KOLOM = [
        'ID', 'Nama Pemohon', 'Nama Kuasa', 'Nomor WA', 'Wilayah', 'Kode Wilayah', 'Jenis Hak',
        'Nomor Hak', 'Nomor SU', 'Tahun SU', 'Keperluan', 'Upload SU', 'Upload Koordinat',
        'Petugas Pemetaan', 'Tanggal Masuk', 'Status', 'Catatan Terakhir', 'Nomor Berkas',
        'Jenis NIB', 'NIB', 'Koordinat X', 'Koordinat Y', 'Screenshot Plotting', 'Berita Acara', 'Hasil Validasi',
    ];

    public function handle(): int
    {
        $baris = $this->baca($this->argument('csv'));
        if ($baris === null) {
            return self::FAILURE;
        }

        $riwayatCsv = $this->option('riwayat') ? $this->bacaRiwayat($this->option('riwayat')) : [];
        if ($riwayatCsv === null) {
            return self::FAILURE;
        }

        $cfg = config('plotting');
        $wilayah = Wilayah::all()->keyBy('kode');
        $desa = Desa::with('kecamatan')->get()->keyBy('kode');
        $petugas = User::where('role', 'PETUGAS')->where('is_active', true)->get()
            ->keyBy(fn (User $u) => mb_strtoupper(trim($u->name)));

        $rencana = [];
        $error = [];
        $peringatan = [];
        $lewat = 0;

        foreach ($baris as $no => $r) {
            $label = "Data ke-{$no} ({$r['Nomor Berkas']})";

            if (RiwayatPermohonan::where('catatan', 'like', "%[zite:{$r['ID']}]%")->exists()) {
                $lewat++;
                continue;
            }

            $salah = [];

            // wilayah, kecamatan, desa
            $w = $wilayah['W' . str_pad(preg_replace('/\D/', '', $r['Wilayah']), 2, '0', STR_PAD_LEFT)] ?? null;
            $d = $desa[trim($r['Kode Wilayah'])] ?? null;
            if (! $w) $salah[] = "wilayah '{$r['Wilayah']}' tidak dikenal";
            if (! $d) $salah[] = "kode desa '{$r['Kode Wilayah']}' tidak ada di master desa";
            if ($w && $d && (int) $d->kecamatan->wilayah_id !== (int) $w->id) $salah[] = "desa {$d->nama} bukan bagian dari {$w->nama}";

            // status
            $statusLama = trim($r['Status']);
            $status = self::STATUS[mb_strtoupper($statusLama)] ?? null;
            if (! $status) $salah[] = "status '{$statusLama}' tidak dikenal";

            // isian
            $nomorHak = str_pad(preg_replace('/\D/', '', $r['Nomor Hak']), 5, '0', STR_PAD_LEFT);
            $nomorSu = str_pad(preg_replace('/\D/', '', $r['Nomor SU']), 5, '0', STR_PAD_LEFT);
            $wa = preg_replace('/\D/', '', $r['Nomor WA']);
            $wa = preg_replace('/^0/', '62', $wa);
            if (! preg_match('/^\d{5}$/', $nomorHak)) $salah[] = "nomor hak '{$r['Nomor Hak']}' tidak valid";
            if (! preg_match('/^\d{5}$/', $nomorSu)) $salah[] = "nomor SU '{$r['Nomor SU']}' tidak valid";
            if (! preg_match('/^628\d{7,11}$/', $wa)) $salah[] = "nomor WA '{$r['Nomor WA']}' tidak valid";
            if (! in_array($r['Jenis Hak'], $cfg['jenis_hak'], true)) $salah[] = "jenis hak '{$r['Jenis Hak']}' tidak dikenal";
            if (! in_array($r['Keperluan'], $cfg['keperluan'], true)) $salah[] = "keperluan '{$r['Keperluan']}' tidak dikenal";
            if (trim($r['Nama Pemohon']) === '') $salah[] = 'nama pemohon kosong';
            if (! preg_match('/^PLOT\/(\d{5})\/(\d{4})$/', trim($r['Nomor Berkas']))) $salah[] = "nomor berkas '{$r['Nomor Berkas']}' tidak valid";

            try {
                $masuk = Carbon::parse($r['Tanggal Masuk'])->setTimezone(config('app.timezone'));
            } catch (\Throwable) {
                $masuk = null;
                $salah[] = "tanggal masuk '{$r['Tanggal Masuk']}' tidak terbaca";
            }

            // hasil plotting
            $hasil = trim($r['Hasil Validasi']) ?: null;
            if ($hasil !== null && ! array_key_exists($hasil, $cfg['hasil_validasi'])) $salah[] = "hasil validasi '{$hasil}' tidak dikenal";
            if (in_array($status, [S::Diperiksa, S::Selesai], true) && ! $hasil) $salah[] = 'status ' . $statusLama . ' tapi hasil validasi kosong';
            $perluBa = $hasil && ($cfg['hasil_validasi'][$hasil] ?? false);
            $jenisNib = strtoupper(trim($r['Jenis NIB'])) === 'NIBEL' ? 'NIBEL' : 'NIB';
            $nib = preg_replace('/\D/', '', $r['NIB']) ?: null;
            if ($perluBa && in_array($status, [S::Diperiksa, S::Selesai], true)) {
                if (! $nib || ! is_numeric($r['Koordinat X']) || ! is_numeric($r['Koordinat Y'])) $salah[] = 'NIB/koordinat belum lengkap';
                if (trim($r['Screenshot Plotting']) === '') $salah[] = 'screenshot plotting kosong';
            }

            // petugas (harus dari wilayah berkas)
            $namaPetugas = mb_strtoupper(trim($r['Petugas Pemetaan']));
            $pt = $namaPetugas !== '' ? ($petugas[$namaPetugas] ?? null) : null;
            if ($pt && $w && (int) $pt->wilayah_id !== (int) $w->id) {
                $peringatan[] = "{$label}: petugas {$pt->name} bukan dari {$w->nama}, tidak dipakai";
                $pt = null;
            }
            if ($status && $status !== S::Baru && ! $pt) {
                $salah[] = "status {$statusLama} butuh petugas, tapi akun petugas aktif '{$r['Petugas Pemetaan']}' tidak ditemukan";
            }
            if ($status === S::Baru && $namaPetugas !== '' && ! $pt) {
                $peringatan[] = "{$label}: akun petugas '{$r['Petugas Pemetaan']}' tidak ditemukan, masuk sebagai Menunggu Penugasan";
            }
            if ($status === S::Baru && $pt) {
                $status = S::Ditugaskan; // di Zite petugas sudah ditentukan sejak awal
            }

            // lampiran
            $file = ['SU' => trim($r['Upload SU']), 'KOORDINAT' => trim($r['Upload Koordinat'])];
            if (trim($r['Screenshot Plotting']) !== '') $file['SCREENSHOT'] = trim($r['Screenshot Plotting']);
            if ($status === S::Selesai && trim($r['Berita Acara']) !== '') $file['BERITA_ACARA'] = trim($r['Berita Acara']);
            foreach ($file as $jenis => $url) {
                if ($url === '' || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_HOST) !== self::HOST) {
                    $salah[] = "link {$jenis} kosong atau bukan dari " . self::HOST;
                }
            }

            if ($salah) {
                foreach ($salah as $s) $error[] = "{$label}: {$s}";
                continue;
            }
            if ($riwayatCsv && ! isset($riwayatCsv[trim($r['Nomor Permohonan'] ?? '')])) {
                $peringatan[] = "{$label}: tidak ada di CSV riwayat, riwayatnya dibuat ringkas";
            }

            $rencana[] = [
                'zite' => $r['ID'],
                'riwayat' => $riwayatCsv[trim($r['Nomor Permohonan'] ?? '')] ?? [],
                'nomor' => trim($r['Nomor Berkas']),
                'masuk' => $masuk,
                'statusLama' => $statusLama,
                'petugas' => $pt?->name,
                'file' => $file,
                'data' => [
                    'nama_pemohon' => trim($r['Nama Pemohon']),
                    'nama_kuasa' => trim($r['Nama Kuasa']) ?: '-',
                    'nomor_wa' => $wa,
                    'wilayah_id' => $w->id,
                    'kecamatan_id' => $d->kecamatan_id,
                    'desa_id' => $d->id,
                    'jenis_hak' => $r['Jenis Hak'],
                    'nomor_hak' => $nomorHak,
                    'nomor_su' => $nomorSu,
                    'tahun_su' => (int) $r['Tahun SU'],
                    'keperluan' => $r['Keperluan'],
                ],
                'alur' => [
                    'status' => $status,
                    'petugas_id' => $pt?->id,
                    'ditugaskan_at' => $pt ? $masuk : null,
                    'hasil_validasi' => $hasil,
                    'jenis_nib' => $perluBa && $nib ? $jenisNib : null,
                    'nib' => $perluBa ? $nib : null,
                    'koordinat_x' => $perluBa && is_numeric($r['Koordinat X']) ? $r['Koordinat X'] : null,
                    'koordinat_y' => $perluBa && is_numeric($r['Koordinat Y']) ? $r['Koordinat Y'] : null,
                    'catatan_terakhir' => trim($r['Catatan Terakhir']) ?: null,
                    'selesai_at' => $status === S::Selesai ? now() : null,
                ],
            ];
        }

        if ($error) {
            foreach ($error as $e) $this->error($e);
            $this->error('Tidak ada yang diimpor. Perbaiki data (atau buat akun petugasnya dulu) lalu jalankan ulang.');

            return self::FAILURE;
        }

        // nomor berkas: yang masuk duluan tetap, yang dobel diberi nomor baru
        usort($rencana, fn ($a, $b) => $a['masuk'] <=> $b['masuk']);
        $dipakai = Permohonan::pluck('nomor_berkas')->flip()->all();
        $maks = [];
        foreach ($rencana as $x) {
            [, $urut, $th] = $this->pecah($x['nomor']);
            $maks[$th] = max($maks[$th] ?? 0, $urut,
                (int) Permohonan::where('tahun', $th)->max('nomor_urut'),
                (int) DB::table('nomor_berkas')->where('tahun', $th)->value('terakhir'));
        }
        foreach ($rencana as &$x) {
            [, $urut, $th] = $this->pecah($x['nomor']);
            if (isset($dipakai[$x['nomor']])) {
                $urut = ++$maks[$th];
                $baru = sprintf('PLOT/%05d/%d', $urut, $th);
                $peringatan[] = "Nomor {$x['nomor']} dobel ({$x['data']['nama_pemohon']}), diganti jadi {$baru}. Kabari pemohonnya.";
                $x['nomor'] = $baru;
            }
            $dipakai[$x['nomor']] = true;
            $x['data'] += ['nomor_berkas' => $x['nomor'], 'nomor_urut' => $urut, 'tahun' => $th];
        }
        unset($x);

        // ringkasan
        foreach ($peringatan as $p) $this->warn($p);
        $this->info("Siap diimpor: " . count($rencana) . " berkas. Sudah pernah diimpor (dilewati): {$lewat}.");
        $this->table(['Status', 'Jumlah'], collect($rencana)->countBy(fn ($x) => $x['alur']['status']->getLabel())
            ->map(fn ($n, $s) => [$s, $n])->values());

        $aktifBaru = collect($rencana)->filter(fn ($x) => $x['alur']['status'] !== S::Selesai)->countBy(fn ($x) => $x['data']['wilayah_id']);
        foreach ($wilayah as $w) {
            $total = Permohonan::where('wilayah_id', $w->id)->aktif()->count() + ($aktifBaru[$w->id] ?? 0);
            if ($total >= $w->kuota_aktif) {
                $this->warn("{$w->nama}: {$total} berkas aktif, kuota {$w->kuota_aktif}. Form publik untuk wilayah ini akan tertutup sampai antrean berkurang.");
            }
        }

        if ($this->option('uji')) {
            $this->info('Mode uji: tidak ada yang disimpan.');

            return self::SUCCESS;
        }
        if (! $rencana || ! $this->confirm('Lanjut impor dan unduh lampirannya?', true)) {
            return self::SUCCESS;
        }

        $ok = 0;
        $gagal = 0;
        $bar = $this->output->createProgressBar(count($rencana));
        foreach ($rencana as $x) {
            try {
                $this->simpan($x);
                $ok++;
            } catch (\Throwable $e) {
                $gagal++;
                $this->newLine();
                $this->error("{$x['nomor']}: " . $e->getMessage());
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine(2);

        // counter nomor berkas tidak boleh di bawah nomor terbesar yang sudah ada
        foreach (array_keys($maks) as $th) {
            $terbesar = (int) Permohonan::where('tahun', $th)->max('nomor_urut');
            DB::table('nomor_berkas')->insertOrIgnore(['tahun' => $th, 'terakhir' => 0]);
            DB::table('nomor_berkas')->where('tahun', $th)->where('terakhir', '<', $terbesar)->update(['terakhir' => $terbesar]);
        }

        $this->info("Berhasil: {$ok}. Gagal: {$gagal}.");
        if ($gagal) {
            $this->warn('Jalankan ulang perintah yang sama. Berkas yang sudah masuk otomatis dilewati.');
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }

    private function simpan(array $x): void
    {
        $tersimpan = [];

        try {
            DB::transaction(function () use ($x, &$tersimpan) {
                $p = new Permohonan($x['data']);
                $p->forceFill($x['alur']);
                $p->created_at = $x['masuk'];
                $p->save();

                foreach ($x['file'] as $jenis => $url) {
                    [$path, $nama, $mime, $ukuran] = $this->unduh($url, "permohonan/{$p->tahun}/{$p->id}");
                    $tersimpan[] = $path;

                    $p->lampiran()->create([
                        'jenis' => $jenis, 'disk' => 'local', 'path' => $path,
                        'nama_asli' => $nama, 'mime' => $mime, 'ukuran' => $ukuran,
                    ]);
                }

                $terakhir = null;
                if ($x['riwayat']) {
                    foreach ($x['riwayat'] as $h) {
                        $catatan = $h['catatan'] . ($terakhir === null ? " [zite:{$x['zite']}]" : '');
                        $this->riwayat($p, $h['status'], $h['oleh'], trim($catatan), $h['waktu'], $h['user_id']);
                        $terakhir = $h['status'];
                    }
                } else {
                    $this->riwayat($p, S::Baru, 'Pemohon', "Permohonan diterima [zite:{$x['zite']}]", $x['masuk']);
                    $terakhir = S::Baru;
                }

                // status akhir harus sama dengan baris riwayat terakhir (mis. Baru di Zite yang sudah punya petugas)
                if ($p->status !== $terakhir) {
                    $catatan = 'Diimpor dari Zite'
                        . ($x['petugas'] ? ", petugas {$x['petugas']}" : '') . '.'
                        . ($p->catatan_terakhir ? " {$p->catatan_terakhir}" : '');
                    $this->riwayat($p, $p->status, 'Sistem (impor Zite)', $catatan, now());
                }
            });
        } catch (\Throwable $e) {
            foreach ($tersimpan as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    private function riwayat(Permohonan $p, S $status, string $aktor, string $catatan, Carbon $waktu, ?int $userId = null): void
    {
        $r = $p->riwayat()->make(['aktor' => $aktor, 'status' => $status, 'catatan' => $catatan ?: null, 'user_id' => $userId]);
        $r->created_at = $waktu;
        $r->save();
    }

    /** @return array{0: string, 1: string, 2: string, 3: int} path, nama asli, mime, ukuran */
    private function unduh(string $url, string $folder): array
    {
        $isi = Http::timeout(60)->retry(3, 2000)->get($url)->body();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: 'application/octet-stream';

        if ($isi === '' || in_array($mime, ['text/html', 'application/xhtml+xml'], true)) {
            throw new \RuntimeException("isi berkas tidak valid: {$url}");
        }

        // nama di Zite: <32 karakter acak>_<nama asli>
        $namaUrl = rawurldecode(basename((string) parse_url($url, PHP_URL_PATH)));
        $nama = NamaFile::aman(preg_replace('/^[A-Za-z0-9]{32}_/', '', $namaUrl));
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        $ext = preg_match('/^[a-z0-9]{1,5}$/', $ext) ? $ext : 'bin';

        $path = "{$folder}/" . Str::random(40) . ".{$ext}";
        Storage::disk('local')->put($path, $isi);

        return [$path, $nama, $mime, strlen($isi)];
    }

    /** @return array{0: string, 1: int, 2: int} */
    private function pecah(string $nomor): array
    {
        preg_match('/^PLOT\/(\d{5})\/(\d{4})$/', $nomor, $m);

        return [$nomor, (int) $m[1], (int) $m[2]];
    }

    /** @return array<string, list<array>>|null  nomor permohonan => riwayat urut waktu */
    private function bacaRiwayat(string $file): ?array
    {
        $baris = $this->bacaCsv($file, ['Status', 'Permohonan', 'Catatan', 'Oleh', 'Waktu']);
        if ($baris === null) {
            return null;
        }

        $user = User::all()->keyBy(fn (User $u) => mb_strtoupper(trim($u->name)));
        $hasil = [];
        foreach ($baris as $no => $r) {
            $status = self::STATUS[mb_strtoupper(trim($r['Status']))] ?? null;
            if (! $status) {
                $this->error("Riwayat data ke-{$no}: status '{$r['Status']}' tidak dikenal");

                return null;
            }
            $oleh = trim($r['Oleh']) ?: 'Sistem';
            $hasil[trim($r['Permohonan'])][] = [
                'status' => $status,
                'catatan' => trim($r['Catatan']),
                'oleh' => $oleh,
                'user_id' => $user[mb_strtoupper($oleh)]->id ?? null,
                'waktu' => Carbon::parse($r['Waktu'])->setTimezone(config('app.timezone')),
            ];
        }
        foreach ($hasil as &$daftar) {
            usort($daftar, fn ($a, $b) => $a['waktu'] <=> $b['waktu']);
        }

        return $hasil;
    }

    private function baca(string $file): ?array
    {
        return $this->bacaCsv($file, self::KOLOM);
    }

    private function bacaCsv(string $file, array $wajib): ?array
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
            $this->error('Kolom tidak ditemukan di CSV: ' . implode(', ', $kurang));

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
