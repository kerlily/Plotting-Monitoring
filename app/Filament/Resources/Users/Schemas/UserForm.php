<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Wilayah;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(255),

                TextInput::make('nip')
                    ->label('NIP')
                    ->required()
                    ->rule('regex:/^[0-9]{1,20}$/')
                    ->maxLength(20)
                    ->unique(ignoreRecord: true),

                Select::make('role')
                    ->label('Role')
                    ->options([
                        'ADMIN' => 'Admin',
                        'KASI' => 'Kasi',
                        'KOORDINATOR' => 'Koordinator',
                        'PETUGAS' => 'Petugas',
                    ])
                    ->required()
                    ->live(),

                Select::make('wilayah_id')
                    ->label('Wilayah Penempatan')
                    ->options(fn (): array => Wilayah::query()
                        ->orderBy('kode')
                        ->pluck('nama', 'id')
                        ->all())
                    ->searchable()
                    ->preload()
                    ->placeholder('Pilih wilayah')
                    ->required(fn (Get $get): bool => $get('role') !== 'ADMIN'),

                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),

                Toggle::make('is_active')
                    ->label('Akun Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
