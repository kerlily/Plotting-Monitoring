<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistikBerkas extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
    return auth()->check() && ! auth()->user()->isLoket() && ! auth()->user()->isPengelolaSt();
    }

    protected function getStats(): array
    {
        $u = auth()->user();

        // satu query untuk semua status; key hasilnya string mentah ('BARU', dst.)
        $n = Permohonan::visibleTo($u)
            ->selectRaw('status, COUNT(*) AS n')
            ->groupBy('status')
            ->pluck('n', 'status');

        $hitung = fn (S ...$status): int => (int) collect($status)->sum(fn (S $s) => $n[$s->value] ?? 0);

        $selesaiBulanIni = Permohonan::visibleTo($u)
            ->where('status', S::Selesai)
            ->where('selesai_at', '>=', now()->startOfMonth())
            ->count();

        if ($u->isPetugas()) {
            $perlu = $hitung(S::Ditugaskan, S::Revisi);

            return [
                Stat::make('Perlu dikerjakan', $perlu)
                    ->description($hitung(S::Revisi) . ' di antaranya revisi')
                    ->color($perlu > 0 ? 'warning' : 'gray'),
                Stat::make('Sedang dikerjakan', $hitung(S::Dikerjakan))
                    ->description('Belum diserahkan ke koordinator')
                    ->color('gray'),
                Stat::make('Menunggu koordinator', $hitung(S::Diperiksa))
                    ->description('Sudah Anda serahkan')
                    ->color('primary'),
                Stat::make('Selesai bulan ini', $selesaiBulanIni)
                    ->color('success'),
            ];
        }

        $belum = $hitung(S::Baru);
        $periksa = $hitung(S::Diperiksa);
        $revisi = $hitung(S::Revisi);

        return [
            Stat::make('Belum ditugaskan', $belum)
                ->description('Menunggu koordinator')
                ->color($belum > 0 ? 'danger' : 'gray'),
            Stat::make('Dalam pengerjaan', $hitung(S::Ditugaskan, S::Dikerjakan))
                ->description('Ditugaskan atau dikerjakan petugas')
                ->color('warning'),
            Stat::make('Perlu diperiksa', $periksa)
                ->description('Menunggu keputusan koordinator')
                ->color($periksa > 0 ? 'primary' : 'gray'),
            Stat::make('Dalam revisi', $revisi)
                ->description('Dikembalikan ke petugas')
                ->color($revisi > 0 ? 'danger' : 'gray'),
            Stat::make('Selesai bulan ini', $selesaiBulanIni)
                ->color('success'),
        ];
    }
}
