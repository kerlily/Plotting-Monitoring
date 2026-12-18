<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'nip',
    'email',
    'password',
    'role',
    'wilayah_id',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'ADMIN' => 'Admin',
        'KASI' => 'Kasi',
        'KOORDINATOR' => 'Koordinator',
        'PETUGAS' => 'Petugas',
        'LOKET' => 'Loket',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Permohonan::class, 'petugas_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active === true
            && in_array($this->role, array_keys(self::ROLES), true);
    }

    public function isAdmin(): bool { return $this->role === 'ADMIN'; }
    public function isKasi(): bool { return $this->role === 'KASI'; }
    public function isKoordinator(): bool { return $this->role === 'KOORDINATOR'; }
    public function isPetugas(): bool { return $this->role === 'PETUGAS'; }
    public function isLoket(): bool { return $this->role === 'LOKET'; }

    /** Role yang boleh diberikan user ini ke akun lain. Loket hanya bisa dibuat admin. */
    public function roleYangBolehDiatur(): array
    {
        return match (true) {
            $this->isAdmin() => self::ROLES,
            $this->isKasi() => array_intersect_key(self::ROLES, array_flip(['KOORDINATOR', 'PETUGAS'])),
            default => [],
        };
    }
}
