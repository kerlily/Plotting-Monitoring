<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratTugas extends Model
{
    protected $table = 'surat_tugas';

    protected $guarded = ['id'];

    public const JENIS_TUGAS = [
        'Pemecahan Bidang',
        'Penggabungan Bidang',
        'Penataan Batas',
        'Pengukuran dan Pemetaan Kadastral',
    ];

    public const STATUS = [
        'AKTIF' => 'Aktif',
        'SELESAI' => 'Selesai',
        'DIBATALKAN' => 'Dibatalkan',
    ];

    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    protected function casts(): array
    {
        return [
            'pembantu' => 'array',
            'biaya' => 'array',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'selesai_at' => 'datetime',
        ];
    }

    public function getNomorAttribute(): string
    {
        return "{$this->nomor_urut}/St-11.32/" . self::ROMAWI[$this->bulan] . "/{$this->tahun}";
    }

    public function wilayah(): BelongsTo { return $this->belongsTo(Wilayah::class); }
    public function kecamatan(): BelongsTo { return $this->belongsTo(Kecamatan::class); }
    public function desa(): BelongsTo { return $this->belongsTo(Desa::class); }

    /** Koordinator aktif wilayah; kalau data lama ada dua, yang dibuat duluan. */
    public static function koordinator(int $wilayahId): ?User
    {
        return self::pejabat('KOORDINATOR', $wilayahId);
    }

    public static function kasi(int $wilayahId): ?User
    {
        return self::pejabat('KASI', $wilayahId);
    }

    private static function pejabat(string $role, int $wilayahId): ?User
    {
        return User::where('role', $role)->where('wilayah_id', $wilayahId)
            ->where('is_active', true)->orderBy('id')->first();
    }
}
