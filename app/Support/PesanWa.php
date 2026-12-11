<?php

namespace App\Support;

use App\Models\Permohonan;
use Illuminate\Support\Str;

class PesanWa
{
    public static function selesai(Permohonan $p): string
    {
        $p->loadMissing(['kecamatan', 'desa']);

        $perluBa = (bool) (config('plotting.hasil_validasi')[$p->hasil_validasi] ?? false);
        $templat = config('plotting.wa.' . ($perluBa ? 'dengan_ba' : 'tanpa_ba'));

        return strtr($templat, [
            '{nama}' => $p->nama_pemohon,
            '{nomor_berkas}' => $p->nomor_berkas,
            '{kecamatan}' => Str::title($p->kecamatan->nama),
            '{desa}' => Str::title($p->desa->nama),
            '{jenis_hak}' => $p->jenis_hak,
            '{nomor_hak}' => $p->nomor_hak,
            '{hasil}' => $p->hasil_validasi ?? '-',
            '{jadwal}' => JamLayanan::jadwal(),
        ]);
    }
}
