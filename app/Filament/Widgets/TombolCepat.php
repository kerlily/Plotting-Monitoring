<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\InputPermohonan;
use App\Filament\Resources\HariLiburs\HariLiburResource;
use App\Filament\Resources\MonitoringUkur\MonitoringUkurResource;
use App\Filament\Resources\Pemantauan\PemantauanResource;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Filament\Resources\SuratTugas\SuratTugasResource;
use App\Filament\Resources\TugasUkur\TugasUkurResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Wilayahs\WilayahResource;
use Filament\Widgets\Widget;

/** Pintasan di dasbor. Hanya menu yang boleh dibuka user yang ditampilkan. */
class TombolCepat extends Widget
{
    protected string $view = 'filament.widgets.tombol-cepat';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->check() && ! auth()->user()->isKasi();
    }

    public function getTombol(): array
    {
        $daftar = [
            [TugasUkurResource::class, 'Tugas Ukur Saya', 'heroicon-o-map-pin'],
            [SuratTugasResource::class, 'Surat Tugas', 'heroicon-o-envelope'],
            [PermohonanResource::class, 'Permohonan', 'heroicon-o-document-text'],
            [PemantauanResource::class, 'Pemantauan Berkas', 'heroicon-o-clipboard-document-check'],
            [InputPermohonan::class, 'Input Permohonan', 'heroicon-o-pencil-square'],
            [MonitoringUkurResource::class, 'Monitoring Ukur', 'heroicon-o-presentation-chart-line'],
            [UserResource::class, 'Pengguna', 'heroicon-o-users'],
            [WilayahResource::class, 'Wilayah & Kuota', 'heroicon-o-map'],
            [HariLiburResource::class, 'Hari Libur', 'heroicon-o-calendar-days'],
        ];

        $tombol = [];
        foreach ($daftar as [$kelas, $label, $ikon]) {
            if (! $kelas::canAccess()) {
                continue;
            }

            $tombol[] = [
                'label' => $label,
                'ikon' => $ikon,
                'url' => $kelas::getUrl(),
                'angka' => $kelas::getNavigationBadge(),
            ];
        }

        return $tombol;
    }
}
