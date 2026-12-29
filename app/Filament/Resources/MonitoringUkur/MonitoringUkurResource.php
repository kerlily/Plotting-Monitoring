<?php

namespace App\Filament\Resources\MonitoringUkur;

use App\Filament\Resources\MonitoringUkur\Pages\ListMonitoringUkur;
use App\Filament\Resources\MonitoringUkur\Pages\ViewMonitoringUkur;
use App\Models\SuratTugas;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Pantauan tugas petugas ukur, hanya untuk dilihat. */
class MonitoringUkurResource extends Resource
{
    protected static ?string $model = SuratTugas::class;
    protected static ?string $slug = 'monitoring-ukur';
    protected static ?string $modelLabel = 'Tugas Ukur';
    protected static ?string $pluralModelLabel = 'Monitoring Petugas Ukur';
    protected static ?string $navigationLabel = 'Monitoring Ukur';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;
    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return (bool) $u?->is_active && ! in_array($u->role, ['PETUGAS_UKUR', 'LOKET'], true); // petugas ukur punya menu sendiri
    }

    public static function canView(Model $record): bool { return static::canViewAny(); }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    /** Admin dan loket melihat semua wilayah; yang lain hanya wilayahnya. */
    public static function getEloquentQuery(): Builder
    {
        $u = auth()->user();

        return parent::getEloquentQuery()
            ->whereNotNull('asisten_id')
            ->when(! $u->isAdmin() && ! $u->isLoket(), fn (Builder $q) => $q->whereIn('wilayah_id', array_filter([
                $u->wilayah_id,
                $u->wilayahDikelola?->id,
            ])))
            ->with(['wilayah', 'kecamatan', 'desa']);
    }

    public static function getNavigationBadge(): ?string
    {
        $u = auth()->user();
        $tahap = ['PETUGAS' => 'PEMETAAN', 'KOORDINATOR' => 'KOORDINATOR'][$u->role] ?? null;

        if (! $tahap) {
            return null;
        }

        $n = SuratTugas::where('status', 'AKTIF')->where('tahap_di', $tahap)
            ->where('wilayah_id', $u->wilayah_id)->count();

        return $n ? (string) $n : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Tugas')->columns(3)->schema([
                TextEntry::make('nomor')->label('Nomor surat'),
                TextEntry::make('nama_pemohon')->label('Pemohon'),
                TextEntry::make('jenis_tugas')->label('Jenis tugas'),
                TextEntry::make('asisten_nama')->label('Petugas ukur'),
                TextEntry::make('wilayah.nama')->label('Wilayah'),
                TextEntry::make('lama')->label('Total pengerjaan')
                    ->state(fn (SuratTugas $record): string => $record->lamaHari() . ' hari'),
            ]),
            Section::make('Riwayat')->schema([
                View::make('filament.surat-tugas.riwayat')
                    ->viewData(fn (SuratTugas $record): array => ['surat' => $record]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ditugaskan_at', 'desc')
            ->columns([
                TextColumn::make('nomor_urut')->label('Nomor')
                    ->formatStateUsing(fn (SuratTugas $record): string => $record->nomor)
                    ->description(fn (SuratTugas $record) => $record->jenis_tugas)
                    ->searchable(),
                TextColumn::make('nama_pemohon')->label('Pemohon')->searchable(),
                TextColumn::make('asisten_nama')->label('Petugas ukur')->searchable(),
                TextColumn::make('desa.nama')->label('Lokasi')
                    ->formatStateUsing(fn ($state) => Str::title($state))
                    ->description(fn (SuratTugas $record) => Str::title($record->kecamatan->nama) . ' · ' . $record->wilayah->nama),
                TextColumn::make('ditugaskan_at')->label('Diturunkan')->dateTime('d M Y H:i')->sortable()
                    ->description(fn (SuratTugas $record) => 'Total: ' . $record->lamaHari() . ' hari'
                        . ($record->terlambat() ? ' · LEWAT ' . SuratTugas::BATAS_HARI . ' HARI' : ''))
                    ->color(fn (SuratTugas $record): ?string => $record->terlambat() ? 'danger' : null)
                    ->icon(fn (SuratTugas $record): ?string => $record->terlambat() ? 'heroicon-o-exclamation-triangle' : null),
                TextColumn::make('tahap')->label('Progres')->badge()
                    ->state(fn (SuratTugas $record): string => $record->tahap())
                    ->color(fn (SuratTugas $record): string => match (true) {
                        $record->status === 'SELESAI' => 'success',
                        $record->status === 'DIBATALKAN' => 'gray',
                        $record->tahap_di !== 'UKUR' => 'warning',
                        default => 'info',
                    }),
            ])
            ->filters([SelectFilter::make('status')->options(SuratTugas::STATUS)->default('AKTIF')])
            ->recordActions([ViewAction::make()->label('Detail')])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada tugas')
            ->poll('60s');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMonitoringUkur::route('/'),
            'view' => ViewMonitoringUkur::route('/{record}'),
        ];
    }
}
