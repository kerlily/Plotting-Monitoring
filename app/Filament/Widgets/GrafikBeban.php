<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPermohonan as S;
use App\Models\SuratTugas;
use App\Models\User;
use App\Models\Wilayah;
use Filament\Widgets\ChartWidget;

/** Beban aktif: per petugas (koordinator, operator) atau per wilayah (admin). */
class GrafikBeban extends ChartWidget
{
    protected static ?int $sort = 5;

    protected ?string $maxHeight = '240px';

    public static function canView(): bool
    {
        // disembunyikan juga kalau belum ada datanya, supaya tidak ada kotak kosong
        return in_array(auth()->user()?->role, ['ADMIN', 'KOORDINATOR', 'PENGELOLA_ST'], true)
            && array_sum((new static)->getData()['datasets'][0]['data']) > 0;
    }

    public function getHeading(): string
    {
        return match (auth()->user()->role) {
            'ADMIN' => 'Berkas plotting aktif per wilayah',
            'KOORDINATOR' => 'Beban petugas pemetaan',
            default => 'Beban petugas ukur',
        };
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $u = auth()->user();

        $n = match ($u->role) {
            'ADMIN' => Wilayah::orderBy('kode')
                ->withCount(['permohonan as n' => fn ($q) => $q->where('status', '!=', S::Selesai)])
                ->pluck('n', 'nama'),
            'KOORDINATOR' => User::where('role', 'PETUGAS')->where('is_active', true)
                ->where('wilayah_id', $u->wilayah_id ?? 0)->orderBy('name')
                ->withCount(['tugas as n' => fn ($q) => $q->aktif()])
                ->pluck('n', 'name'),
            default => SuratTugas::where('wilayah_id', $u->wilayahDikelola?->id ?? 0)
                ->where('status', 'AKTIF')->where('tahap_di', 'UKUR')
                ->selectRaw('asisten_nama, COUNT(*) AS n')->groupBy('asisten_nama')->pluck('n', 'asisten_nama'),
        };

        return [
            'labels' => $n->keys()->all(),
            'datasets' => [['label' => 'Aktif', 'data' => $n->values()->all(),
                'backgroundColor' => '#1c5fa8', 'borderColor' => '#1c5fa8']],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'datasets' => ['bar' => ['maxBarThickness' => 28]],
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}

