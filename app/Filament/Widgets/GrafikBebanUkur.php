<?php

namespace App\Filament\Widgets;

use App\Models\SuratTugas;

/** Admin: tugas ukur aktif per petugas ukur, semua wilayah. */
class GrafikBebanUkur extends GrafikBeban
{
    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'ADMIN'
            && array_sum((new static)->getData()['datasets'][0]['data']) > 0;
    }

    public function getHeading(): string
    {
        return 'Beban petugas ukur';
    }

    protected function getData(): array
    {
        $n = SuratTugas::where('status', 'AKTIF')->where('tahap_di', 'UKUR')
            ->selectRaw('asisten_nama, COUNT(*) AS n')->groupBy('asisten_nama')->orderByDesc('n')
            ->pluck('n', 'asisten_nama');

        return [
            'labels' => $n->keys()->all(),
            'datasets' => [['label' => 'Aktif', 'data' => $n->values()->all(),
                'backgroundColor' => '#16a34a', 'borderColor' => '#16a34a']],
        ];
    }
}
