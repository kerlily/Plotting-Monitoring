<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanTugas extends Model
{
    protected $table = 'surat_tugas_catatan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dibalas_at' => 'datetime'];
    }

    public function surat(): BelongsTo { return $this->belongsTo(SuratTugas::class, 'surat_tugas_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function tujuan(): BelongsTo { return $this->belongsTo(User::class, 'tujuan_id'); }
}
