<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Wilayah;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use App\Models\User;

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
                    ->options(fn (): array => auth()->user()->roleYangBolehDiatur())
                    ->required()
                    ->live()
                    ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),

                Select::make('wilayah_id')
                    ->label('Wilayah Penempatan')
                    ->helperText('Penempatan utama. Tidak berubah walau petugas ditugaskan ke wilayah lain.')
                    ->options(fn (): array => Wilayah::query()->orderBy('kode')->pluck('nama', 'id')->all())
                    ->default(fn () => auth()->user()->isKasi() ? auth()->user()->wilayah_id : null)
                    ->disabled(fn (): bool => auth()->user()->isKasi())
                    ->visible(fn (Get $get): bool => $get('role') !== 'ADMIN')
                    ->required(fn (Get $get): bool => ! auth()->user()->isKasi() && $get('role') !== 'ADMIN'),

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
                    ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),
            ]);
    }
}
