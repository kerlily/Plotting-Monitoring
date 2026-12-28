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
                    ->label('NIP atau Email')
                    ->placeholder('Masukkan NIP atau email')
                    ->required()
                    ->maxLength(255)
                    ->autocomplete('username')
                    ->autofocus(),

                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }


protected function getCredentialsFromFormData(array $data): array
{
    $isi = trim($data['nip']);
    $kolom = str_contains($isi, '@') ? 'email' : 'nip';

    return [
        $kolom => $kolom === 'email' ? strtolower($isi) : $isi,
        'password' => $data['password'],
        'is_active' => true, // akun nonaktif otomatis gagal login, pesannya sama
    ];
}

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.nip' => 'NIP/email atau password salah.',
        ]);
    }
}
