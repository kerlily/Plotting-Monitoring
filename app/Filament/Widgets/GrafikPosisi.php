<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use App\Models\SuratTugas;
use Filament\Widgets\ChartWidget;

/** Pekerjaan aktif sedang ada di mana. Untuk koordinator dan operator. */
class GrafikPosisi extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $maxHeight = '240px';

    public static function canView(): bool
    {
        // disembunyikan juga kalau belum ada datanya, supaya tidak ada kotak kosong
        return in_array(auth()->user()?->role, ['KOORDINATOR', 'PENGELOLA_ST', 'ADMIN'], true)
            && array_sum((new static)->getData()['datasets'][0]['data']) > 0;
    }

    public function getHeading(): string
    {
        return $this->plotting() ? 'Status berkas plotting aktif' : 'Posisi surat tugas aktif';
    }

    /** true: status plotting, false: posisi surat tugas. */
    protected function plotting(): bool
    {
        return in_array(auth()->user()->role, ['KOORDINATOR', 'ADMIN'], true);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $u = auth()->user();

        if ($this->plotting()) {
            $status = collect([S::Baru, S::Ditugaskan, S::Dikerjakan, S::Diperiksa, S::Revisi]);
            $n = Permohonan::visibleTo($u)->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
            $label = $status->map(fn (S $s) => $s->getLabel())->all();
            $angka = $status->map(fn (S $s) => (int) ($n[$s->value] ?? 0))->all();
        } else {
            $n = SuratTugas::when(! $u->isAdmin(), fn ($q) => $q->where('wilayah_id', $u->wilayahDikelola?->id ?? 0))
                ->where('status', 'AKTIF')
                ->selectRaw('tahap_di, COUNT(*) AS n')->groupBy('tahap_di')->pluck('n', 'tahap_di');
            $label = array_values(SuratTugas::TAHAP);
            $angka = array_map(fn (string $t) => (int) ($n[$t] ?? 0), array_keys(SuratTugas::TAHAP));
        }

        return [
            'labels' => $label,
            'datasets' => [['data' => $angka,
                'backgroundColor' => ['#94a3b8', '#1c5fa8', '#eab308', '#16a34a', '#dc3545']]],
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
