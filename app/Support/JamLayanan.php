<?php

namespace App\Support;

use App\Models\HariLibur;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class JamLayanan
{
    /**
     * null = sedang buka; string = alasan tutup.
     * $untukKirim = true memberi toleransi menit setelah jam tutup (dipakai saat submit).
     */
    public static function alasanTutup(?CarbonInterface $now = null, bool $untukKirim = false): ?string
    {
        $c = config('plotting.layanan');
        if ($c['abaikan']) {
            return null;
        }

        $now ??= now(); // timezone app sudah Asia/Jakarta

        if (! in_array($now->dayOfWeekIso, $c['hari'], true)) {
            return 'Penerimaan berkas plotting hanya hari ' . self::namaHari() . '.';
        }

        $libur = HariLibur::whereDate('tanggal', $now->toDateString())->first();
        if ($libur) {
            return 'Hari ini libur' . ($libur->keterangan ? " ({$libur->keterangan})" : '') . '. Tidak ada penerimaan berkas.';
        }

        $tutup = Carbon::createFromFormat('H:i', $c['tutup'], $now->getTimezone())
            ->setDateFrom($now)
            ->addMinutes($untukKirim ? (int) ($c['toleransi_menit'] ?? 0) : 0);
        $buka = Carbon::createFromFormat('H:i', $c['buka'], $now->getTimezone())->setDateFrom($now);

        if ($now->lt($buka) || $now->gte($tutup)) {
            return "Penerimaan berkas plotting hanya pukul {$c['buka']} – {$c['tutup']} WIB.";
        }

        return null;
    }

    /** Contoh: "Senin – Jumat, 08:00 – 14:00 WIB (kecuali hari libur)". */
    public static function jadwal(): string
    {
        $c = config('plotting.layanan');

        return self::namaHari() . ", {$c['buka']} – {$c['tutup']} WIB (kecuali hari libur)";
    }

    /** Kapan penerimaan berikutnya dibuka, atau null kalau tidak ketemu dalam 60 hari. */
    public static function bukaBerikutnya(?CarbonInterface $now = null): ?Carbon
    {
        $c = config('plotting.layanan');
        $now = Carbon::instance($now ?? now());

        $libur = HariLibur::whereBetween('tanggal', [$now->toDateString(), $now->copy()->addDays(60)->toDateString()])
            ->pluck('tanggal')
            ->map(fn ($t) => $t->toDateString())
            ->flip();

        for ($i = 0; $i <= 60; $i++) {
            $hari = $now->copy()->startOfDay()->addDays($i);
            if (! in_array($hari->dayOfWeekIso, $c['hari'], true) || $libur->has($hari->toDateString())) {
                continue;
            }

            $buka = Carbon::createFromFormat('H:i', $c['buka'], $hari->getTimezone())->setDateFrom($hari);
            $tutup = Carbon::createFromFormat('H:i', $c['tutup'], $hari->getTimezone())->setDateFrom($hari);

            if ($i === 0 && $now->gte($tutup)) {
                continue; // hari ini sudah lewat jam tutup
            }

            return $buka;
        }

        return null;
    }

    private static function namaHari(): string
    {
        $hari = array_values(config('plotting.layanan.hari'));
        $nama = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

        $berurutan = count($hari) > 2 && $hari === range($hari[0], $hari[0] + count($hari) - 1);

        return $berurutan
            ? $nama[$hari[0]] . ' sampai ' . $nama[end($hari)]
            : implode(', ', array_map(fn ($h) => $nama[$h], $hari));
    }
}
