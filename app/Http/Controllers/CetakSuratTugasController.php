<?php

namespace App\Http\Controllers;

use App\Models\SuratTugas;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CetakSuratTugasController extends Controller
{
    public function __invoke(Request $request, SuratTugas $suratTugas)
    {
        $user = $request->user();
        $pengelola = $user->bisaKelolaSuratTugas() && $user->wilayahDikelola->id === $suratTugas->wilayah_id;
        // Kasi hanya boleh membuka surat selesai di wilayahnya
        $kasiWilayah = $user->is_active && $user->isKasi() && $user->wilayah_id === $suratTugas->wilayah_id
            && $suratTugas->status === 'SELESAI';
        $petugasUkur = $user->bisaUkur() && $suratTugas->asisten_id === $user->id;
        abort_unless($pengelola || $kasiWilayah || $petugasUkur, 403);

        $s = $suratTugas->loadMissing(['wilayah', 'kecamatan', 'desa']);
        $kasi = $s->kasi_nama ? null : SuratTugas::kasi($s->wilayah_id);
        $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI'];
        $nomorWilayah = (int) ltrim($s->wilayah->kode, 'W');

        $html = view('pdf.surat-tugas', [
            's' => $s,
            'logo' => 'data:image/jpeg;base64,' . base64_encode(file_get_contents(resource_path('images/logo-bpn.jpg'))),
            'kasiNama' => $s->kasi_nama ?? $kasi?->name,
            'kasiNip' => $s->kasi_nip ?? $kasi?->nip,
            'seksi' => 'Wilayah ' . ($romawi[$nomorWilayah] ?? $nomorWilayah),
            'desa' => Str::title($s->desa->nama),
            'kecamatan' => Str::title($s->kecamatan->nama),
        ])->render();

        $opt = new Options();
        $opt->setIsRemoteEnabled(false);
        $opt->setIsPhpEnabled(false);
        $opt->setChroot(resource_path());
        $opt->setFontDir(storage_path('fonts'));
        $opt->setFontCache(storage_path('fonts'));
        $opt->setDefaultFont('times');

        $pdf = new Dompdf($opt);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        $nama = 'Surat-Tugas-' . preg_replace('/[^0-9A-Za-z]+/', '-', $s->nomor) . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nama}\"",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
