<?php

namespace App\Support;

use App\Enums\StatusPermohonan as S;
use Illuminate\Support\Collection;

class StatusPublik
{
    /** Langkah yang terlihat pemohon: [nama singkat, keterangan]. */
    public const LANGKAH = [
        0 => ['Diterima', 'Permohonan diterima'],
        1 => ['Dikerjakan', 'Sedang dikerjakan petugas pemetaan'],
        2 => ['Diperiksa', 'Sedang diperiksa koordinator'],
        3 => ['Selesai', 'Selesai diproses'],
    ];

    public static function indeks(S $s): int
    {
        return match ($s) {
            S::Baru => 0,
            S::Ditugaskan, S::Dikerjakan, S::Revisi => 1,
            S::Diperiksa => 2,
            S::Selesai => 3,
        };
    }

    /**
     * Waktu pertama kali tiap langkah tercapai, hanya sampai langkah saat ini.
     * Bolak-balik revisi tidak terlihat dari luar.
     *
     * @param  Collection<int, \App\Models\RiwayatPermohonan>  $riwayat  urut lama ke baru
     * @return array<int, array{nama: string, keterangan: string, waktu: \Illuminate\Support\Carbon}>
     */
    public static function linimasa(Collection $riwayat, int $sekarang): array
    {
        $pertama = [];
        foreach ($riwayat as $r) {
            $i = self::indeks($r->status);
            if ($i <= $sekarang && ! isset($pertama[$i])) {
                $pertama[$i] = $r->created_at;
            }
        }
        ksort($pertama);

        return collect($pertama)->map(fn ($waktu, $i) => [
            'nama' => self::LANGKAH[$i][0],
            'keterangan' => self::LANGKAH[$i][1],
            'waktu' => $waktu,
        ])->values()->all();
    }
}
