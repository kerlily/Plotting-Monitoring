<?php

namespace App\Support;

use App\Models\HariLibur;
use Carbon\CarbonInterface;

class JamLayanan
{
    /** null = sedang buka; string = alasan tutup. */
    public static function alasanTutup(?CarbonInterface $now = null): ?string
    {
        $c = config('plotting.layanan');
        if ($c['abaikan']) {
            return null;
        }

        $now ??= now(); // timezone app sudah Asia/Jakarta

        if (! in_array($now->dayOfWeekIso, $c['hari'], true)) {
            return 'Penerimaan berkas plotting hanya hari Senin sampai Jumat.';
        }

        $libur = HariLibur::whereDate('tanggal', $now->toDateString())->first();
        if ($libur) {
            return 'Hari ini libur' . ($libur->keterangan ? " ({$libur->keterangan})" : '') . '. Tidak ada penerimaan berkas.';
        }

        $jam = $now->format('H:i');
        if ($jam < $c['buka'] || $jam >= $c['tutup']) {
            return "Penerimaan berkas plotting hanya pukul {$c['buka']} – {$c['tutup']} WIB.";
        }

        return null;
    }
}
