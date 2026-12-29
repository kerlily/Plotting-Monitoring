<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use App\Models\Wilayah;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserForm
{
    /** Role yang tidak terikat wilayah. */
    private const TANPA_WILAYAH = ['ADMIN', 'LOKET', 'PETUGAS_UKUR'];

    private const WAJIB_NIP = ['KASI', 'KOORDINATOR', 'PETUGAS', 'PENGELOLA_ST'];

    private const TANPA_NIP = ['LOKET', 'PETUGAS_UKUR'];

    /** Role yang bisa dicentang sebagai pengelola surat tugas di wilayahnya. */
    public const BISA_JADI_PENGELOLA = ['KASI', 'KOORDINATOR', 'PETUGAS'];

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
                    ->required(fn (Get $get): bool => in_array($get('role'), self::WAJIB_NIP, true))
                    ->visible(fn (Get $get): bool => ! in_array($get('role'), self::TANPA_NIP, true))
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? $state : null)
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
                    ->visible(fn (Get $get): bool => ! in_array($get('role'), self::TANPA_WILAYAH, true))
                    ->required(fn (Get $get): bool => ! auth()->user()->isKasi()
                        && ! in_array($get('role'), self::TANPA_WILAYAH, true)),

                TextInput::make('email')
                    ->label('Email (untuk login)')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (?string $state): string => strtolower(trim((string) $state))),

                Checkbox::make('is_petugas_ukur')
                    ->label('Juga Petugas Ukur')
                    ->visible(fn (Get $get): bool => auth()->user()->isAdmin() && $get('role') !== 'PETUGAS_UKUR'),

                Checkbox::make('jadi_pengelola_st')
                    ->label('Juga Operator di wilayahnya')
                    ->dehydrated(false)
                    ->visible(fn (Get $get): bool => auth()->user()->isAdmin()
                        && in_array($get('role'), self::BISA_JADI_PENGELOLA, true))
                    ->rule(fn (Get $get, ?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
                        $lama = Wilayah::find($get('wilayah_id'))?->pengelolaSt;

                        if ($value && $lama?->is_active && ! $lama->is($record)) {
                            $fail("Wilayah ini sudah punya operator: {$lama->name}.");
                        }
                    }),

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
