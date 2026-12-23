<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    protected $table = 'wilayah';

    protected $fillable = [
        'kode',
        'nama',
        'kuota_aktif',
        'pengelola_st_id',
    ];

    public function pengelolaSt(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengelola_st_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function kecamatan(): HasMany
    {
        return $this->hasMany(Kecamatan::class);
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }
}
