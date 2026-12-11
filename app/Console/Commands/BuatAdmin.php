<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class BuatAdmin extends Command
{
    protected $signature = 'plotting:buat-admin';
    protected $description = 'Membuat akun admin (login dengan NIP + password)';

    public function handle(): int
    {
        $nip = text('NIP', required: true, validate: fn (string $v) => match (true) {
            ! preg_match('/^\d{1,20}$/', $v) => 'NIP hanya angka, maksimal 20 digit.',
            User::where('nip', $v)->exists() => 'NIP sudah terdaftar.',
            default => null,
        });

        $nama = text('Nama lengkap', required: true, validate: fn (string $v) => mb_strlen($v) > 255 ? 'Terlalu panjang.' : null);

        $pw = password('Password (min. 12 karakter)', required: true,
            validate: fn (string $v) => strlen($v) < 12 ? 'Minimal 12 karakter.' : null);

        if (password('Ulangi password', required: true) !== $pw) {
            $this->error('Password tidak sama. Tidak ada yang disimpan.');
            return self::FAILURE;
        }

        User::create([
            'nip' => $nip,
            'name' => $nama,
            'password' => $pw,          // otomatis di-hash oleh cast 'hashed' di model User
            'role' => 'ADMIN',
            'wilayah_id' => null,
            'is_active' => true,
        ]);

        $this->info("Admin {$nama} dibuat. Login di /admin dengan NIP {$nip}.");
        return self::SUCCESS;
    }
}
