<?php

namespace App\Models;

use App\Enums\StatusPermohonan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiwayatPermohonan extends Model
{
    protected $table = 'riwayat_permohonan';
    public const UPDATED_AT = null;
    protected $fillable = ['permohonan_id', 'user_id', 'aktor', 'status', 'catatan'];

    protected function casts(): array
    {
        return ['status' => StatusPermohonan::class];
    }

    public function permohonan(): BelongsTo { return $this->belongsTo(Permohonan::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function lampiran(): HasMany { return $this->hasMany(Lampiran::class, 'riwayat_id'); }
}
