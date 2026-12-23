<?php

namespace App\Filament\Widgets;

use App\Models\SuratTugas;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SuratTugasSelesai extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isKasi() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Surat Tugas Selesai')
            ->query(fn (): Builder => SuratTugas::query()
                ->where('wilayah_id', auth()->user()->wilayah_id ?? 0)
                ->where('status', 'SELESAI')
                ->with(['desa', 'kecamatan']))
            ->defaultSort('selesai_at', 'desc')
            ->columns([
                TextColumn::make('nomor_urut')->label('Nomor')
                    ->formatStateUsing(fn (SuratTugas $record): string => $record->nomor)
                    ->searchable(),
                TextColumn::make('nama_pemohon')->label('Pemohon')->searchable(),
                TextColumn::make('jenis_tugas')->label('Jenis tugas')->wrap(),
                TextColumn::make('desa.nama')->label('Lokasi')
                    ->formatStateUsing(fn ($state) => Str::title($state))
                    ->description(fn (SuratTugas $record) => Str::title($record->kecamatan->nama)),
                TextColumn::make('selesai_at')->label('Selesai')->dateTime('d M Y H:i')->sortable(),
            ])
            ->recordActions([
                Action::make('cetak')->label('Lihat PDF')->icon('heroicon-o-document-text')
                    ->url(fn (SuratTugas $record): string => route('surat-tugas.cetak', $record), true),
            ])
            ->emptyStateHeading('Belum ada surat tugas yang selesai')
            ->paginated([10, 25])
            ->poll('60s');
    }
}
