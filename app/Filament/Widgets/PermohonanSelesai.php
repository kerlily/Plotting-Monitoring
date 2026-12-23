<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Models\Permohonan;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PermohonanSelesai extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isKasi() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Permohonan Plotting Selesai')
            ->query(fn (): Builder => Permohonan::query()
                ->visibleTo(auth()->user())
                ->where('status', S::Selesai)
                ->with(['desa', 'kecamatan', 'petugas']))
            ->defaultSort('selesai_at', 'desc')
            ->columns([
                TextColumn::make('nomor_berkas')->label('No. Berkas')->searchable(),
                TextColumn::make('nama_pemohon')->label('Pemohon')->searchable(),
                TextColumn::make('desa.nama')->label('Lokasi')
                    ->formatStateUsing(fn ($state) => Str::title($state))
                    ->description(fn (Permohonan $record) => Str::title($record->kecamatan->nama)),
                TextColumn::make('petugas.name')->label('Petugas')->placeholder('-'),
                TextColumn::make('hasil_validasi')->label('Hasil')->wrap()->placeholder('-'),
                TextColumn::make('selesai_at')->label('Selesai')->dateTime('d M Y H:i')->sortable(),
            ])
            ->recordActions([
                Action::make('lihat')->label('Lihat')->icon('heroicon-o-eye')
                    ->url(fn (Permohonan $record): string => PermohonanResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Belum ada permohonan yang selesai')
            ->paginated([10, 25])
            ->poll('60s');
    }
}
