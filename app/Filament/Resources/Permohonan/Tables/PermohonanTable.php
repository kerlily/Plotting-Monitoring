<?php

namespace App\Filament\Resources\Permohonan\Tables;

use App\Enums\StatusPermohonan;
use App\Filament\Resources\Permohonan\PermohonanResource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PermohonanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('nomor_berkas')->label('No. Berkas')
                    ->searchable()->fontFamily(FontFamily::Mono)->weight(FontWeight::Bold),
                TextColumn::make('nama_pemohon')->label('Pemohon')
                    ->searchable(['nama_pemohon', 'nama_kuasa'])
                    ->description(fn ($record) => $record->nama_kuasa),
                TextColumn::make('desa.nama')->label('Lokasi')
                    ->formatStateUsing(fn ($state) => Str::title($state))
                    ->description(fn ($record) => Str::title($record->kecamatan->nama) . ' · ' . $record->wilayah->nama),
                TextColumn::make('jenis_hak')->label('Hak')
                    ->searchable(['nomor_hak'])
                    ->description(fn ($record) => 'No. ' . $record->nomor_hak),
                TextColumn::make('petugas.name')->label('Petugas')->placeholder('Belum ditugaskan'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Masuk')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(StatusPermohonan::class),
                SelectFilter::make('wilayah_id')->label('Wilayah')
                    ->relationship('wilayah', 'nama')
                    ->visible(fn () => auth()->user()->isAdmin()),

            ])
            ->recordUrl(fn ($record) => PermohonanResource::getUrl('view', ['record' => $record]))
            ->recordActions([])
            ->toolbarActions([])
            ->poll('60s');
    }
}
