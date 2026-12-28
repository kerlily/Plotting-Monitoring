<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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
            'ditugaskan_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // petugas ukur dipilih/diganti: salin nama & NIP, dan mulai hitung waktunya
        static::saving(function (SuratTugas $s) {
            if ($s->isDirty('asisten_id') && ($u = User::find($s->asisten_id))) {
                $s->asisten_nama = $u->name;
                $s->asisten_nip = $u->nip;
                $s->ditugaskan_at = now();
                $s->tahap_di = 'UKUR';
                $s->langsung = false;
            }
        });
    }

    public function asisten(): BelongsTo { return $this->belongsTo(User::class, 'asisten_id'); }

    /** Jumlah hari sejak tugas diturunkan sampai selesai (atau sampai hari ini). */
    public function lamaHari(): int
    {
        $mulai = $this->ditugaskan_at ?? $this->created_at;

        return (int) $mulai->copy()->startOfDay()->diffInDays(($this->selesai_at ?? now())->copy()->startOfDay());
    }

    /** Akun yang bisa dipilih sebagai petugas ukur, beserta jumlah tugas aktifnya. */
    public static function pilihanPetugasUkur(): array
    {
        $beban = static::where('status', 'AKTIF')->whereNotNull('asisten_id')
            ->selectRaw('asisten_id, COUNT(*) AS n')->groupBy('asisten_id')->pluck('n', 'asisten_id');

        return User::where('is_active', true)
            ->where(fn ($q) => $q->where('role', 'PETUGAS_UKUR')->orWhere('is_petugas_ukur', true))
            ->orderBy('name')->get()
            ->mapWithKeys(fn (User $u) => [$u->id => $u->name . ' (' . ($beban[$u->id] ?? 0) . ' tugas aktif)'])
            ->all();
    }

    public function catatan(): HasMany { return $this->hasMany(CatatanTugas::class); }

    public function revisiTerbuka(): ?CatatanTugas
    {
        return $this->catatan()->where('tipe', 'REVISI')->whereNull('dibalas_at')->first();
    }

    public function tahap(): string
    {
        return match (true) {
            $this->status !== 'AKTIF' => self::STATUS[$this->status] ?? $this->status,
            $this->tahap_di === 'PEMETAAN' => 'Diperiksa Petugas Pemetaan',
            $this->tahap_di === 'KOORDINATOR' => 'Menunggu ACC Koordinator',
            $this->catatan()->where('tipe', 'REVISI')->exists() => 'Revisi di Petugas Ukur',
            $this->catatan()->exists() => 'Dikerjakan',
            default => 'Ditugaskan',
        };
    }

    /** Boleh melihat riwayat & file: petugas ukur, pengelola wilayah, dan yang ikut berbalas. */
    public function terlibat(User $u): bool
    {
        return $u->is_active && (
            $this->asisten_id === $u->id
            || $this->wilayah->pengelola_st_id === $u->id
            || ($u->wilayah_id === $this->wilayah_id && in_array($u->role, ['PETUGAS', 'KOORDINATOR'], true))
            || $this->catatan()->where(fn ($q) => $q->where('user_id', $u->id)->orWhere('tujuan_id', $u->id))->exists()
        );
    }

    /** Selisih hari kalender, mis. "3 hari". */
    public static function hari(\DateTimeInterface $dari, ?\DateTimeInterface $sampai = null): int
    {
        return (int) Carbon::instance($dari)->startOfDay()
            ->diffInDays(Carbon::instance($sampai ?? now())->startOfDay());
    }

      public const TAHAP = [
        'UKUR' => 'Petugas Ukur',
        'PEMETAAN' => 'Petugas Pemetaan',
        'KOORDINATOR' => 'Koordinator',
    ];

    public function waktuPerOrang(): array
    {
        $sampai = $this->status === 'AKTIF' ? now() : ($this->selesai_at ?? $this->updated_at);
        $di = 'UKUR';
        $dari = $this->ditugaskan_at ?? $this->created_at;
        $hasil = [];

        foreach ($this->catatan()->whereNotNull('ke')->orderBy('id')->get() as $c) {
            $hasil[self::TAHAP[$di]] = ($hasil[self::TAHAP[$di]] ?? 0) + self::hari($dari, $c->created_at);
            [$di, $dari] = [$c->ke, $c->created_at];
        }

        $hasil[self::TAHAP[$di]] = ($hasil[self::TAHAP[$di]] ?? 0) + self::hari($dari, $sampai);

        return $hasil;
    }

    public function giliranPemetaan(User $u): bool
    {
        return $this->status === 'AKTIF' && $this->tahap_di === 'PEMETAAN'
            && $u->is_active && $u->role === 'PETUGAS' && $u->wilayah_id === $this->wilayah_id;
    }

    public function giliranKoordinator(User $u): bool
    {
        return $this->status === 'AKTIF' && $this->tahap_di === 'KOORDINATOR'
            && $u->is_active && $u->role === 'KOORDINATOR' && $u->wilayah_id === $this->wilayah_id;
    }

    public const BATAS_HARI = 14;

    /** Belum selesai dan sudah lebih dari 14 hari kalender sejak ditugaskan. */
    public function terlambat(): bool
    {
        return $this->status === 'AKTIF' && $this->tahap_di === 'UKUR' && $this->lamaHari() > self::BATAS_HARI;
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
