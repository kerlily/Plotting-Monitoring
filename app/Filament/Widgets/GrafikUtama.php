<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use App\Models\SuratTugas;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

/** Pekerjaan selesai per bulan, 6 bulan terakhir. */
class GrafikUtama extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Selesai per bulan';

    protected ?string $maxHeight = '240px';

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $u = auth()->user();
        $bulan = collect(range(5, 0))->map(fn (int $i) => now()->startOfMonth()->subMonths($i));
        $sejak = $bulan->first();

        $hitung = function (Builder $q) use ($bulan, $sejak): array {
            $n = $q->where('selesai_at', '>=', $sejak)->pluck('selesai_at')
                ->countBy(fn ($t) => $t->format('Y-m'));

            return $bulan->map(fn ($b) => $n[$b->format('Y-m')] ?? 0)->all();
        };

        $plotting = in_array($u->role, ['ADMIN', 'KASI', 'KOORDINATOR', 'PETUGAS', 'LOKET'], true);

        $surat = match (true) {
            $u->role === 'ADMIN' => SuratTugas::query(),
            in_array($u->role, ['KASI', 'KOORDINATOR'], true) => SuratTugas::where('wilayah_id', $u->wilayah_id ?? 0),
            $u->role === 'PENGELOLA_ST' => SuratTugas::where('wilayah_id', $u->wilayahDikelola?->id ?? 0),
            $u->role === 'PETUGAS_UKUR' => SuratTugas::where('asisten_id', $u->id),
            default => null,
        };

        $data = [];

        if ($plotting) {
            $q = $u->isLoket() ? Permohonan::query() : Permohonan::visibleTo($u);
            $data[] = ['label' => 'Plotting', 'data' => $hitung($q->where('status', S::Selesai)),
                'backgroundColor' => '#1c5fa8', 'borderColor' => '#1c5fa8'];
        }

        if ($surat) {
            $data[] = ['label' => 'Surat tugas', 'data' => $hitung($surat->where('status', 'SELESAI')),
                'backgroundColor' => '#16a34a', 'borderColor' => '#16a34a'];
        }

        return [
            'labels' => $bulan->map(fn ($b) => $b->translatedFormat('M Y'))->all(),
            'datasets' => $data,
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
