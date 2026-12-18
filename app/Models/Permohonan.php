<?php

namespace App\Models;

use App\Enums\StatusPermohonan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permohonan extends Model
{
    /** Nilai hasil_validasi untuk berkas yang ditolak langsung oleh petugas. */
    public const HASIL_TOLAK = 'Tidak Dapat Diproses';

    protected $table = 'permohonan';

    // sengaja TIDAK memasukkan status/petugas_id/disetujui_oleh/tanpa_kuota:
    // kolom alur kerja hanya diubah lewat action yang sudah dicek hak aksesnya
    protected $fillable = [
        'nomor_berkas', 'tahun', 'nomor_urut',
        'nama_pemohon', 'nama_kuasa', 'nomor_wa',
        'wilayah_id', 'kecamatan_id', 'desa_id',
        'jenis_hak', 'nomor_hak', 'nomor_su', 'tahun_su', 'keperluan',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusPermohonan::class,
            'tanpa_kuota' => 'boolean',
            'ditugaskan_at' => 'datetime',
            'selesai_at' => 'datetime',
            'notif_wa_at' => 'datetime',
        ];
    }

    public function wilayah(): BelongsTo { return $this->belongsTo(Wilayah::class); }
    public function kecamatan(): BelongsTo { return $this->belongsTo(Kecamatan::class); }
    public function desa(): BelongsTo { return $this->belongsTo(Desa::class); }
    public function petugas(): BelongsTo { return $this->belongsTo(User::class, 'petugas_id'); }
    public function penugas(): BelongsTo { return $this->belongsTo(User::class, 'ditugaskan_oleh'); }
    public function riwayat(): HasMany { return $this->hasMany(RiwayatPermohonan::class)->latest('id'); }
    public function lampiran(): HasMany { return $this->hasMany(Lampiran::class); }

    public function ditolak(): bool
    {
        return $this->status === StatusPermohonan::Selesai && $this->hasil_validasi === self::HASIL_TOLAK;
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', '!=', StatusPermohonan::Selesai);
    }

    /** Permohonan hari ini yang dihitung ke kuota (input pegawai dan berkas yang ditolak petugas tidak ikut). */
    public function scopeHariIni(Builder $q): Builder
    {
        return $q->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
            ->where('tanpa_kuota', false)
            ->where(fn (Builder $w) => $w->whereNull('hasil_validasi')
                ->orWhere('hasil_validasi', '!=', self::HASIL_TOLAK));
    }

    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return match (true) {
            $u->isAdmin() => $q,
            $u->isKasi(), $u->isKoordinator() => $q->where('wilayah_id', $u->wilayah_id ?? 0),
            $u->isPetugas() => $q->where('petugas_id', $u->id),
            default => $q->whereRaw('1 = 0'),
        };
    }
}
