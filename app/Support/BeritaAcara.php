<?php

namespace App\Support;

use App\Models\Lampiran;
use App\Models\Permohonan;
use App\Models\RiwayatPermohonan;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class BeritaAcara
{
    private const KOTAK_MM = 118; // area gambar di dalam bingkai 120mm

    /** Render PDF dan kembalikan isinya (bytes). */
    public function render(Permohonan $p, ?User $koordinator, bool $draf = false): string
    {
        $p->loadMissing(['petugas', 'wilayah', 'kecamatan', 'desa']);

        $shot = $p->lampiran()->where('jenis', 'SCREENSHOT')->latest('id')->first();
        if (! $shot) {
            throw new RuntimeException('Screenshot plotting tidak ditemukan.');
        }

        $html = view('pdf.berita-acara', [
            'p' => $p,
            'koordinator' => $koordinator,
            'draf' => $draf,
            'logo' => $this->dataUri(file_get_contents(resource_path('images/logo-bpn.jpg')), 'image/jpeg'),
            'gambar' => $this->gambar(Storage::disk($shot->disk)->get($shot->path), $shot->mime),
            'tanggal' => now()->translatedFormat('j F Y'),
            'judulDesa' => Str::title($p->desa->nama),
            'judulKec' => Str::title($p->kecamatan->nama),
        ])->render();

        $opt = new Options();
        $opt->setIsRemoteEnabled(false);   // tidak ambil URL luar
        $opt->setIsPhpEnabled(false);      // tidak eksekusi PHP di HTML
        $opt->setChroot(resource_path());  // tidak baca file di luar folder ini
        $opt->setFontDir(storage_path('fonts'));
        $opt->setFontCache(storage_path('fonts'));
        $opt->setDefaultFont('times');

        $pdf = new Dompdf($opt);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return $pdf->output();
    }

    /** Render lalu simpan sebagai lampiran BERITA_ACARA. Dipanggil di dalam transaksi Setujui. */
    public function simpan(Permohonan $p, User $koordinator, RiwayatPermohonan $r): Lampiran
    {
        $isi = $this->render($p, $koordinator);
        $path = "permohonan/{$p->tahun}/{$p->id}/berita-acara-" . now()->format('YmdHis') . '.pdf';
        Storage::disk('local')->put($path, $isi);

        return $p->lampiran()->create([
            'riwayat_id' => $r->id,
            'jenis' => 'BERITA_ACARA',
            'disk' => 'local',
            'path' => $path,
            'nama_asli' => 'Berita-Acara-' . str_replace('/', '-', $p->nomor_berkas) . '.pdf',
            'mime' => 'application/pdf',
            'ukuran' => strlen($isi),
            'uploaded_by' => $koordinator->id,
        ]);
    }

    /** Hitung ukuran gambar agar muat di kotak tanpa terdistorsi (dompdf tidak mendukung object-fit). */
    private function gambar(string $bytes, string $mime): array
    {
        [$w, $h] = getimagesizefromstring($bytes) ?: [1, 1];
        $k = self::KOTAK_MM;
        [$lebar, $tinggi] = $w >= $h ? [$k, $k * $h / $w] : [$k * $w / $h, $k];

        return [
            'src' => $this->dataUri($bytes, $mime),
            'w' => round($lebar, 2),
            'h' => round($tinggi, 2),
            'top' => round(($k - $tinggi) / 2, 2),
        ];
    }

    private function dataUri(string $bytes, string $mime): string
    {
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}
