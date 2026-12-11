<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kecamatan extends Model
{
    protected $table = 'kecamatan';
    protected $fillable = ['wilayah_id', 'nama'];

    public function wilayah(): BelongsTo { return $this->belongsTo(Wilayah::class); }
    public function desa(): HasMany { return $this->hasMany(Desa::class); }
}
