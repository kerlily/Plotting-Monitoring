<?php

namespace App\Filament\Widgets;

use App\Models\Wilayah;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AntreanWilayah extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $u = auth()->user();

        return $u && ($u->isAdmin() || $u->isKasi() || $u->isKoordinator());
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Antrean per Wilayah')
            ->description('Berkas yang belum selesai dibanding kuota. Kalau penuh, pemohon belum bisa mengajukan ke wilayah itu.')
            ->query(function (): Builder {
                $u = auth()->user();

                return Wilayah::query()
                    ->when(! $u->isAdmin(), fn (Builder $q) => $q->whereKey($u->wilayah_id ?? 0))
                    ->withCount(['permohonan as aktif_count' => fn (Builder $q) => $q->aktif()])
                    ->orderBy('kode');
            })
            ->columns([
                TextColumn::make('nama')->label('Wilayah'),
                TextColumn::make('aktif_count')
                    ->label('Antrean aktif')
                    ->formatStateUsing(fn ($state, Wilayah $r) => "{$state} / {$r->kuota_aktif}")
                    ->badge()
                    ->color(fn (Wilayah $r) => match (true) {
                        $r->aktif_count >= $r->kuota_aktif => 'danger',
                        $r->aktif_count >= $r->kuota_aktif * 0.8 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('sisa')
                    ->label('Sisa slot')
                    ->state(fn (Wilayah $r) => max(0, $r->kuota_aktif - $r->aktif_count)),
            ])
            ->paginated(false)
            ->poll('60s');
    }
}
