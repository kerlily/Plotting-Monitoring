<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lampiran extends Model
{
    protected $table = 'lampiran';
    protected $fillable = ['permohonan_id', 'riwayat_id', 'jenis', 'disk', 'path', 'nama_asli', 'mime', 'ukuran', 'uploaded_by'];
    protected $hidden = ['disk', 'path']; // path asli jangan pernah bocor ke frontend

    public function permohonan(): BelongsTo { return $this->belongsTo(Permohonan::class); }
}
