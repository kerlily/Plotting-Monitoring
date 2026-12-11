<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPermohonan as S;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class BebanPetugas extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $u = auth()->user();

        return $u && ($u->isAdmin() || $u->isKasi() || $u->isKoordinator());
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Beban Petugas')
            ->description('Berkas aktif per petugas, termasuk berkas dari wilayah lain. Urut dari yang paling sedikit bebannya.')
            ->query(function (): Builder {
                $u = auth()->user();

                return User::query()
                    ->where('role', 'PETUGAS')
                    ->where('is_active', true)
                    // koordinator boleh meminjam petugas wilayah lain, jadi tidak difilter
                    ->when($u->isKasi(), fn (Builder $q) => $q->where('wilayah_id', $u->wilayah_id ?? 0))
                    ->with('wilayah')
                    ->withCount([
                        'tugas as ditugaskan' => fn (Builder $q) => $q->where('status', S::Ditugaskan),
                        'tugas as dikerjakan' => fn (Builder $q) => $q->where('status', S::Dikerjakan),
                        'tugas as diperiksa' => fn (Builder $q) => $q->where('status', S::Diperiksa),
                        'tugas as revisi' => fn (Builder $q) => $q->where('status', S::Revisi),
                        'tugas as total_aktif' => fn (Builder $q) => $q->aktif(),
                    ]);
            })
            ->columns([
                TextColumn::make('name')->label('Petugas')->searchable(),
                TextColumn::make('wilayah.nama')->label('Penempatan')->placeholder('-'),
                TextColumn::make('ditugaskan')->label('Ditugaskan')->sortable(),
                TextColumn::make('dikerjakan')->label('Dikerjakan')->sortable(),
                TextColumn::make('revisi')->label('Revisi')->sortable(),
                TextColumn::make('diperiksa')->label('Diperiksa')->sortable(),
                TextColumn::make('total_aktif')->label('Total aktif')->sortable()->badge()
                    ->color(fn ($state) => $state >= 10 ? 'danger' : ($state >= 5 ? 'warning' : 'success')),
            ])
            ->defaultSort('total_aktif')
            ->paginated([10, 25])
            ->poll('60s');
    }
}
