<?php

namespace App\Http\Controllers;

use App\Actions\BuatPermohonan;
use App\Http\Requests\StorePermohonanRequest;
use App\Models\Permohonan;
use App\Models\Wilayah;
use App\Support\JamLayanan;
use Illuminate\Support\Str;

class FormulirController extends Controller
{
    public function index()
    {
        if ($alasan = JamLayanan::alasanTutup()) {
            $buka = JamLayanan::bukaBerikutnya();
            $jadwal = JamLayanan::jadwal();

            return view('publik.tutup', compact('alasan', 'buka', 'jadwal'));
        }

        $terisi = Permohonan::hariIni()
            ->selectRaw('wilayah_id, COUNT(*) AS n')
            ->groupBy('wilayah_id')
            ->pluck('n', 'wilayah_id');

        $wilayah = Wilayah::orderBy('kode')
            ->with(['kecamatan' => fn ($q) => $q->orderBy('nama'), 'kecamatan.desa' => fn ($q) => $q->orderBy('nama')])
            ->get()
            ->map(fn ($w) => [
                'id' => $w->id,
                'nama' => $w->nama,
                'kuota' => $w->kuota_aktif,
                'terisi' => (int) ($terisi[$w->id] ?? 0),
                'kecamatan' => $w->kecamatan->map(fn ($k) => [
                    'id' => $k->id,
                    'nama' => Str::title($k->nama),
                    'desa' => $k->desa->map(fn ($d) => ['id' => $d->id, 'nama' => Str::title($d->nama)])->values(),
                ])->values(),
            ]);

        $jadwal = JamLayanan::jadwal();

        return view('publik.formulir', compact('wilayah', 'jadwal'));
    }

    public function store(StorePermohonanRequest $request, BuatPermohonan $buat)
    {
        if (JamLayanan::alasanTutup(untukKirim: true)) {
            return redirect()->route('formulir');
        }

        $data = $request->safe()->except(['file_su', 'file_koordinat', 'website']);
        $data['nomor_wa'] = '62' . $data['nomor_wa'];

        $p = $buat($data, $request->file('file_su'), $request->file('file_koordinat'));

        return redirect()->route('formulir.terkirim')->with('nomor_berkas', $p->nomor_berkas);
    }

    public function terkirim()
    {
        $nomor = session('nomor_berkas');

        return $nomor ? view('publik.terkirim', compact('nomor')) : redirect()->route('formulir');
    }
}
