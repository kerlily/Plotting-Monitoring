<?php

namespace App\Filament\Resources\TugasUkur;

use App\Filament\Resources\TugasUkur\Pages\ListTugasUkur;
use App\Filament\Resources\TugasUkur\Pages\ViewTugasUkur;
use App\Models\SuratTugas;
use BackedEnum;
use Filament\Actions\Action;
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

/** Daftar tugas milik petugas ukur yang sedang login. */
class TugasUkurResource extends Resource
{
    protected static ?string $model = SuratTugas::class;
    protected static ?string $slug = 'tugas-ukur';
    protected static ?string $modelLabel = 'Tugas Ukur';
    protected static ?string $pluralModelLabel = 'Tugas Ukur Saya';
    protected static ?string $navigationLabel = 'Tugas Ukur Saya';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool { return auth()->user()?->bisaUkur() ?? false; }
    public static function canView(Model $record): bool
    {
        return static::canViewAny() && $record->asisten_id === auth()->id();
    }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('asisten_id', auth()->id())
            ->with(['wilayah', 'kecamatan', 'desa']);
    }

    public static function getNavigationBadge(): ?string
    {
        $n = static::getEloquentQuery()->where('status', 'AKTIF')->count();

        return $n ? (string) $n : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Tugas')->columns(3)->schema([
                TextEntry::make('nomor')->label('Nomor surat'),
                TextEntry::make('nama_pemohon')->label('Pemohon'),
                TextEntry::make('jenis_tugas')->label('Jenis tugas'),
                TextEntry::make('wilayah.nama')->label('Wilayah'),
                TextEntry::make('desa.nama')->label('Desa')->formatStateUsing(fn ($state) => Str::title($state)),
                TextEntry::make('kecamatan.nama')->label('Kecamatan')->formatStateUsing(fn ($state) => Str::title($state)),
                TextEntry::make('volume')->label('Volume')->suffix(' m2'),
                TextEntry::make('tanggal_mulai')->label('Mulai')->date('d M Y'),
                TextEntry::make('tanggal_selesai')->label('Sampai')->date('d M Y')->placeholder('-'),
            ]),
            Section::make('Tim')->columns(3)->schema([
                TextEntry::make('koordinator_nama')->label('Koordinator'),
                TextEntry::make('pembantu_ukur')->label('Pembantu ukur')
                    ->state(fn (SuratTugas $record): string => collect($record->pembantu)->pluck('nama')->implode(', ')),
            ]),
            Section::make('Waktu')->columns(3)->schema([
                TextEntry::make('ditugaskan_at')->label('Tugas diturunkan')->dateTime('d M Y H:i')->placeholder('-'),
                TextEntry::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => SuratTugas::STATUS[$state] ?? $state),
                TextEntry::make('lama')->label('Total')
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
                TextColumn::make('desa.nama')->label('Lokasi')
                    ->formatStateUsing(fn ($state) => Str::title($state))
                    ->description(fn (SuratTugas $record) => Str::title($record->kecamatan->nama) . ' · ' . $record->wilayah->nama),
                TextColumn::make('ditugaskan_at')->label('Diturunkan')->dateTime('d M Y H:i')->sortable()
                    ->description(fn (SuratTugas $record) => 'Total: ' . $record->lamaHari() . ' hari'
                        . ($record->terlambat() ? ' · LEWAT ' . SuratTugas::BATAS_HARI . ' HARI' : ''))
                    ->color(fn (SuratTugas $record): ?string => $record->terlambat() ? 'danger' : null)
                    ->icon(fn (SuratTugas $record): ?string => $record->terlambat() ? 'heroicon-o-exclamation-triangle' : null),
                TextColumn::make('tahap')->label('Progres')->badge()
                    ->state(fn (SuratTugas $record): string => $record->tahap()),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => SuratTugas::STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'AKTIF' => 'warning',
                        'SELESAI' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([SelectFilter::make('status')->options(SuratTugas::STATUS)->default('AKTIF')])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                Action::make('cetak')->label('Surat')->icon('heroicon-o-document-text')
                    ->url(fn (SuratTugas $record): string => route('surat-tugas.cetak', $record), true),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada tugas')
            ->poll('60s');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTugasUkur::route('/'),
            'view' => ViewTugasUkur::route('/{record}'),
        ];
    }
}
