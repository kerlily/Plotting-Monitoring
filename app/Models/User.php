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
use Illuminate\Database\Eloquent\Relations\HasOne;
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
    'is_petugas_ukur',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'ADMIN' => 'Admin',
        'KASI' => 'Kasi',
        'KOORDINATOR' => 'Koordinator',
        'PETUGAS' => 'Petugas Pemetaan',
        'LOKET' => 'Loket',
        'PENGELOLA_ST' => 'Operator',
        'PETUGAS_UKUR' => 'Petugas Ukur',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_petugas_ukur' => 'boolean',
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

    /** Wilayah yang surat tugasnya dikelola user ini (kalau ditunjuk). */
    public function wilayahDikelola(): HasOne
    {
        return $this->hasOne(Wilayah::class, 'pengelola_st_id');
    }

    /** Ditentukan oleh penunjukan di wilayah, bukan role, supaya koordinator bisa merangkap. */
    public function bisaKelolaSuratTugas(): bool
    {
        return $this->is_active === true && $this->wilayahDikelola()->exists();
    }

    /** Role utama Petugas Ukur, atau akun lain yang dicentang admin. */
    public function bisaUkur(): bool
    {
        return $this->is_active === true && ($this->role === 'PETUGAS_UKUR' || $this->is_petugas_ukur);
    }

    /** Role yang pekerjaannya hanya seputar surat tugas, tanpa urusan permohonan plotting. */
    public function hanyaSuratTugas(): bool
    {
        return in_array($this->role, ['PENGELOLA_ST', 'PETUGAS_UKUR'], true);
    }

    protected static function booted(): void
    {
        // user dipindah wilayah: penunjukan di wilayah lama dicabut
        static::updated(function (User $u) {
            if ($u->wasChanged('wilayah_id')) {
                Wilayah::where('pengelola_st_id', $u->id)
                    ->where('id', '!=', $u->wilayah_id ?? 0)
                    ->update(['pengelola_st_id' => null]);
            }
        });

        // akun baru ber-role pengelola otomatis ditunjuk kalau wilayahnya belum punya yang aktif
        static::saved(function (User $u) {
            if ($u->role !== 'PENGELOLA_ST' || ! $u->is_active || ! $u->wilayah_id) {
                return;
            }

            $w = Wilayah::find($u->wilayah_id);

            if ($w && ! $w->pengelolaSt?->is_active) {
                $w->update(['pengelola_st_id' => $u->id]);
            }
        });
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
    public function isPengelolaSt(): bool { return $this->role === 'PENGELOLA_ST'; }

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
