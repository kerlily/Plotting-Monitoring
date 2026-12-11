<?php

namespace App\Filament\Resources\Permohonan\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PermohonanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Data Permohonan')->columns(3)->schema([
                TextEntry::make('nomor_berkas')->label('Nomor Berkas')->copyable(),
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')->label('Masuk')->dateTime('d M Y H:i'),
                TextEntry::make('nama_pemohon')->label('Nama Pemohon'),
                TextEntry::make('nama_kuasa')->label('Nama Kuasa'),
                TextEntry::make('nomor_wa')->label('Nomor WA')
                    ->formatStateUsing(fn ($state) => '+' . $state)
                    ->url(fn ($record) => 'https://wa.me/' . $record->nomor_wa, true),
                TextEntry::make('desa.nama')->label('Desa/Kelurahan')->formatStateUsing(fn ($state) => Str::title($state)),
                TextEntry::make('kecamatan.nama')->label('Kecamatan')->formatStateUsing(fn ($state) => Str::title($state)),
                TextEntry::make('wilayah.nama')->label('Wilayah'),
                TextEntry::make('jenis_hak')->label('Hak')
                    ->formatStateUsing(fn ($state, $record) => "{$state} No. {$record->nomor_hak}"),
                TextEntry::make('nomor_su')->label('Surat Ukur')
                    ->formatStateUsing(fn ($state, $record) => "No. {$state} / {$record->tahun_su}"),
                TextEntry::make('keperluan'),
                TextEntry::make('petugas.name')->label('Petugas Pemetaan')->placeholder('Belum ditugaskan'),
                TextEntry::make('notif_wa_at')->label('Pemohon diberi tahu')
                    ->dateTime('d M Y H:i')->placeholder('Belum')
                    ->visible(fn ($record) => $record->status === \App\Enums\StatusPermohonan::Selesai),
            ]),

            Section::make('Hasil Plotting')->columns(3)
                ->visible(fn ($record) => filled($record->hasil_validasi))
                ->schema([
                    TextEntry::make('hasil_validasi')->label('Hasil Validasi')->columnSpanFull(),
                    TextEntry::make('nib')->label(fn ($record) => $record->jenis_nib ?? 'NIB')->placeholder('-'),
                    TextEntry::make('koordinat_x')->label('Koordinat X')->placeholder('-'),
                    TextEntry::make('koordinat_y')->label('Koordinat Y')->placeholder('-'),
                ]),

            Section::make('Berkas')->schema([
                ViewEntry::make('lampiran')->hiddenLabel()->view('filament.permohonan.lampiran'),
            ]),

            Section::make('Riwayat')->schema([
                ViewEntry::make('riwayat')->hiddenLabel()->view('filament.permohonan.riwayat'),
            ]),
        ]);
    }
}
