<?php

namespace App\Filament\Pages\Auth;

use Illuminate\Validation\ValidationException;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nip')
                    ->label('NIP')
                    ->placeholder('Masukkan NIP')
                    ->required()
                    ->maxLength(20)
                    ->rule('regex:/^[0-9]+$/')
                    ->autocomplete('username')
                    ->autofocus(),

                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }


protected function getCredentialsFromFormData(array $data): array
{
    return [
        'nip' => $data['nip'],
        'password' => $data['password'],
        'is_active' => true, // akun nonaktif otomatis gagal login, pesannya sama
    ];
}

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.nip' => 'NIP atau password salah.',
        ]);
    }
}
