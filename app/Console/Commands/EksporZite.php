<?php

namespace App\Console\Commands;

use App\Support\NamaFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class EksporZite extends Command
{
    protected $signature = 'plotting:ekspor-zite
        {csv : Path CSV Permohonan Plotting hasil export Zite}
        {--tujuan=lampiran-backup : Folder tujuan backup}
        {--uji : Hanya hitung dan tampilkan rencana, tidak mengunduh}';

    protected $description = 'Unduh semua lampiran (SU, koordinat, screenshot, berita acara) dari CSV Zite ke folder per nomor berkas';

    private const HOST = 'uploads.zite.com';

    /** jenis => nama kolom di CSV */
    private const JENIS = [
        'SU' => 'Upload SU',
        'KOORDINAT' => 'Upload Koordinat',
        'SCREENSHOT' => 'Screenshot Plotting',
        'BERITA_ACARA' => 'Berita Acara',
    ];

    private const EKSTENSI_MIME = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function handle(): int
    {
        $baris = $this->bacaCsv($this->argument('csv'));
        if ($baris === null) {
            return self::FAILURE;
        }

        $tujuan = rtrim((string) $this->option('tujuan'), '/\\');
        $rencana = $this->susunRencana($baris);

        $perJenis = collect($rencana)->countBy('jenis');
        $this->info('Berkas permohonan di CSV : ' . count($baris));
        $this->info('Lampiran yang akan diunduh: ' . count($rencana));
        foreach (self::JENIS as $jenis => $_) {
            $this->line("  {$jenis}: " . ($perJenis[$jenis] ?? 0));
        }

        if ($this->option('uji')) {
            $this->info('Mode uji: tidak ada yang diunduh.');

            return self::SUCCESS;
        }
        if (! $rencana) {
            $this->warn('Tidak ada link lampiran di CSV.');

            return self::SUCCESS;
        }

        if (! is_dir($tujuan) && ! mkdir($tujuan, 0777, true) && ! is_dir($tujuan)) {
            $this->error("Folder {$tujuan} tidak bisa dibuat.");

            return self::FAILURE;
        }

        $laporan = [];
        $ok = $lewat = $gagal = 0;
        $bar = $this->output->createProgressBar(count($rencana));
        $bar->start();

        foreach ($rencana as $x) {
            $dir = "{$tujuan}/{$x['folder']}";
            $path = "{$dir}/{$x['nama']}";

            try {
                if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
                    throw new \RuntimeException('folder tidak bisa dibuat');
                }

                if (is_file($path) && filesize($path) > 0) {
                    $lewat++;
                    $status = 'SUDAH ADA';
                    $ket = '';
                } else {
                    $this->unduh($x['url'], $path);
                    $ok++;
                    $status = 'OK';
                    $ket = '';
                }
            } catch (\Throwable $e) {
                $gagal++;
                $status = 'GAGAL';
                $ket = $e->getMessage();
                @unlink("{$path}.part");
            }

            $laporan[] = [$x['nomor'], $x['jenis'], $x['folder'] . '/' . $x['nama'], $status, $ket, $x['url']];
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->tulisLaporan("{$tujuan}/_laporan.csv", $laporan);

        $this->info("Berhasil: {$ok}. Sudah ada (dilewati): {$lewat}. Gagal: {$gagal}.");
        $this->line("Laporan lengkap: {$tujuan}/_laporan.csv");

        if ($gagal) {
            foreach (array_filter($laporan, fn ($l) => $l[3] === 'GAGAL') as $l) {
                $this->error("{$l[0]} {$l[1]}: {$l[4]}");
            }
            $this->warn('Jalankan ulang perintah yang sama. File yang sudah terunduh otomatis dilewati.');
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }

    /** @return list<array{nomor:string, folder:string, jenis:string, url:string, nama:string}> */
    private function susunRencana(array $baris): array
    {
        $rencana = [];
        $folderDipakai = [];

        foreach ($baris as $r) {
            $id = trim($r['ID'] ?? '');
            $nomor = trim($r['Nomor Berkas'] ?? '');

            // PLOT/00001/2026 -> PLOT-00001-2026
            $folder = $nomor !== ''
                ? preg_replace('~[^A-Za-z0-9._-]+~', '-', $nomor)
                : 'TANPA-NOMOR-' . substr($id, 0, 8);
            if (isset($folderDipakai[$folder])) {
                // nomor berkas dobel di Zite: jangan saling timpa
                $folder .= '_' . substr($id, 0, 8);
            }
            $folderDipakai[$folder] = true;

            $namaDipakai = [];

            foreach (self::JENIS as $jenis => $kolom) {
                // satu sel bisa berisi lebih dari satu link
                preg_match_all('~https?://[^\s,;"\'<>]+~', (string) ($r[$kolom] ?? ''), $m);

                foreach ($m[0] as $url) {
                    if (parse_url($url, PHP_URL_HOST) !== self::HOST) {
                        $this->warn("{$nomor} {$jenis}: link dilewati (bukan dari " . self::HOST . "): {$url}");
                        continue;
                    }

                    $asli = rawurldecode(basename((string) parse_url($url, PHP_URL_PATH)));
                    $asli = preg_replace('/^[A-Za-z0-9]{32}_/', '', $asli); // buang awalan acak Zite
                    $nama = "{$jenis}_" . NamaFile::aman($asli);

                    // nama sama di folder yang sama: tambah nomor
                    if (isset($namaDipakai[$nama])) {
                        $info = pathinfo($nama);
                        $nama = $info['filename'] . '-' . (++$namaDipakai[$nama]) . (isset($info['extension']) ? ".{$info['extension']}" : '');
                    } else {
                        $namaDipakai[$nama] = 1;
                    }

                    $rencana[] = compact('nomor', 'folder', 'jenis', 'url', 'nama');
                }
            }
        }

        return $rencana;
    }

    private function unduh(string $url, string &$path): void
    {
        $res = Http::timeout(120)->retry(3, 2000, throw: false)->get($url);

        if (! $res->successful()) {
            throw new \RuntimeException('HTTP ' . $res->status());
        }

        $isi = $res->body();
        if ($isi === '') {
            throw new \RuntimeException('isi berkas kosong');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: '';
        if (in_array($mime, ['text/html', 'application/xhtml+xml'], true)) {
            throw new \RuntimeException('yang terunduh halaman HTML, bukan berkas (link mungkin kedaluwarsa)');
        }

        // nama tanpa ekstensi: tebak dari isi
        if (pathinfo($path, PATHINFO_EXTENSION) === '' && isset(self::EKSTENSI_MIME[$mime])) {
            $path .= '.' . self::EKSTENSI_MIME[$mime];
        }

        // tulis ke .part dulu supaya tidak ada file setengah jadi
        if (file_put_contents("{$path}.part", $isi) === false || ! rename("{$path}.part", $path)) {
            throw new \RuntimeException('gagal menulis file ke disk');
        }
    }

    private function tulisLaporan(string $file, array $baris): void
    {
        $f = fopen($file, 'w');
        fwrite($f, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
        fputcsv($f, ['nomor_berkas', 'jenis', 'file', 'status', 'keterangan', 'url'], ',', '"', '');
        foreach ($baris as $b) {
            fputcsv($f, $b, ',', '"', '');
        }
        fclose($f);
    }

    private function bacaCsv(string $file): ?array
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

        if ($kurang = array_diff(['ID', 'Nomor Berkas'], $header)) {
            fclose($f);
            $this->error('Kolom tidak ditemukan di CSV: ' . implode(', ', $kurang));

            return null;
        }

        $baris = [];
        while (($row = fgetcsv($f, null, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $baris[] = array_combine($header, array_slice(array_pad($row, count($header), ''), 0, count($header)));
        }
        fclose($f);

        return $baris;
    }
}
