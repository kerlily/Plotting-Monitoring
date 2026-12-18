<?php

namespace App\Actions;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use App\Models\RiwayatPermohonan;
use App\Models\User;
use App\Support\NamaFile;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\BeritaAcara;


class AlurPermohonan
{
    public function __construct(private BeritaAcara $beritaAcara) {}
    private const MIME_LAMPIRAN = ['application/pdf', 'image/jpeg', 'image/png'];
    private const PESAN = [
        'required' => ':attribute wajib diisi.',
        'digits' => ':attribute harus :digits angka.',
        'numeric' => ':attribute harus berupa angka.',
        'between' => ':attribute di luar batas wajar.',
        'in' => ':attribute tidak valid.',
        'min' => ':attribute minimal :min karakter.',
        'max' => ':attribute terlalu panjang.',
    ];

 public function tugaskan(Permohonan $p, User $aktor, int $petugasId): void
{
    $this->jalankan($p, $aktor, 'tugaskan', function (Permohonan $p) use ($aktor, $petugasId) {
        $petugas = User::whereKey($petugasId)
            ->where('role', 'PETUGAS')
            ->where('is_active', true)
            ->where('wilayah_id', $p->wilayah_id)   // hanya petugas wilayah berkas ini
            ->first();

        if (! $petugas) {
            $this->gagal('Petugas tidak ditemukan, sudah nonaktif, atau bukan dari wilayah ini.');
        }
        if ($p->petugas_id === $petugas->id) {
            $this->gagal('Berkas sudah ditugaskan ke petugas ini.');
        }

        $lama = $p->petugas?->name;
        $p->forceFill([
            'petugas_id' => $petugas->id,
            'ditugaskan_oleh' => $aktor->id,
            'ditugaskan_at' => now(),
            'status' => S::Ditugaskan,
        ]);

        return ($lama ? "Dialihkan dari {$lama} ke " : 'Ditugaskan ke ') . $petugas->name;
    });
}
    public function mulai(Permohonan $p, User $aktor): void
    {
        $this->jalankan($p, $aktor, 'mulai', function (Permohonan $p) {
            $revisi = $p->status === S::Revisi;
            $p->status = S::Dikerjakan;

            return $revisi ? 'Mulai mengerjakan revisi' : 'Mulai dikerjakan';
        });
    }

        public function serahkan(Permohonan $p, User $aktor, array $d): void
    {
        $hasil = config('plotting.hasil_validasi');
        $perluBa = (bool) ($hasil[$d['hasil_validasi'] ?? ''] ?? false);
        $perluDeskripsi = in_array($d['hasil_validasi'] ?? '', ['Penataan Batas', 'Tidak Dapat Diproses'], true);
        $jenis = ($d['jenis_nib'] ?? 'NIB') === 'NIBEL' ? 'NIBEL' : 'NIB';
        $koordinat = [Rule::requiredIf($perluBa), 'nullable', 'numeric', 'between:-99999999,99999999'];

        Validator::make($d, [
            'hasil_validasi' => ['required', Rule::in(array_keys($hasil))],
            'jenis_nib' => [Rule::requiredIf($perluBa), 'nullable', Rule::in(['NIB', 'NIBEL'])],
            'nib' => [Rule::requiredIf($perluBa), 'nullable', $jenis === 'NIBEL' ? 'digits:9' : 'digits:5'],
            'koordinat_x' => $koordinat,
            'koordinat_y' => $koordinat,
            'deskripsi_hasil' => [Rule::requiredIf($perluDeskripsi), 'nullable', 'string', 'min:5', 'max:300'],
        ], self::PESAN, [
            'hasil_validasi' => 'Hasil validasi', 'jenis_nib' => 'Jenis NIB', 'nib' => $jenis,
            'koordinat_x' => 'Koordinat X', 'koordinat_y' => 'Koordinat Y',
            'deskripsi_hasil' => 'Deskripsi',
        ])->validate();

        $shot = $perluBa && ! empty($d['screenshot']) ? (string) $d['screenshot'] : null;
        $deskripsi = $perluDeskripsi ? trim((string) $d['deskripsi_hasil']) : null;

        $this->jalankan($p, $aktor, 'serahkan',
            function (Permohonan $p) use ($d, $perluBa, $jenis, $shot, $deskripsi) {
                if ($perluBa && ! $shot && ! $p->lampiran()->where('jenis', 'SCREENSHOT')->exists()) {
                    $this->gagal('Screenshot hasil plotting wajib diunggah.');
                }

                $p->forceFill([
                    'hasil_validasi' => $d['hasil_validasi'],
                    'jenis_nib' => $perluBa ? $jenis : null,
                    'nib' => $perluBa ? $d['nib'] : null,
                    'koordinat_x' => $perluBa ? $d['koordinat_x'] : null,
                    'koordinat_y' => $perluBa ? $d['koordinat_y'] : null,
                    'deskripsi_hasil' => $deskripsi,
                    'catatan_terakhir' => $deskripsi,
                    'status' => S::Diperiksa,
                ]);

                return trim("Diserahkan dengan hasil: {$d['hasil_validasi']}." . ($deskripsi ? " {$deskripsi}" : ''));
            },
            function (Permohonan $p, RiwayatPermohonan $r) use ($shot, $d, $aktor) {
                if ($shot) {
                    $this->lampirkan($p, $r, $aktor, 'SCREENSHOT', [$shot], [$shot => $d['screenshot_nama'] ?? 'screenshot']);
                }
            });
    }

    public function tolak(Permohonan $p, User $aktor, string $alasan): void
{
    $alasan = trim($alasan);

    Validator::make(['alasan' => $alasan], [
        'alasan' => ['required', 'string', 'min:5', 'max:300'],
    ], self::PESAN, ['alasan' => 'Alasan penolakan'])->validate();

    $this->jalankan($p, $aktor, 'tolak', function (Permohonan $p) use ($alasan) {
        $p->forceFill([
            'hasil_validasi' => Permohonan::HASIL_TOLAK,
            'jenis_nib' => null,
            'nib' => null,
            'koordinat_x' => null,
            'koordinat_y' => null,
            'deskripsi_hasil' => $alasan,
            'catatan_terakhir' => $alasan,
            'status' => S::Selesai,
            'selesai_at' => now(),
        ]);

        return "Ditolak petugas: {$alasan}";
    });
}

    public function mintaRevisi(Permohonan $p, User $aktor, string $catatan, array $file = [], array $nama = []): void
    {
        Validator::make(['catatan' => $catatan, 'file' => $file], [
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'file' => ['array', 'max:5'],
        ], self::PESAN, ['catatan' => 'Catatan revisi', 'file' => 'File pendukung'])->validate();

        $this->jalankan($p, $aktor, 'periksa',
            function (Permohonan $p) use ($catatan) {
                $p->forceFill(['status' => S::Revisi, 'catatan_terakhir' => $catatan]);

                return $catatan;
            },
            fn (Permohonan $p, RiwayatPermohonan $r) => $this->lampirkan($p, $r, $aktor, 'REVISI', $file, $nama));
    }

    public function setujui(Permohonan $p, User $aktor, ?string $catatan = null): void
    {
        $catatan = $catatan !== null ? mb_substr(trim($catatan), 0, 2000) : null;

        $this->jalankan($p, $aktor, 'periksa',
            function (Permohonan $p) use ($aktor, $catatan) {
                if ($this->perluBa($p) && ! $p->lampiran()->where('jenis', 'SCREENSHOT')->exists()) {
                    $this->gagal('Belum ada screenshot hasil plotting.');
                }

                $p->forceFill([
                    'status' => S::Selesai,
                    'selesai_at' => now(),
                    'disetujui_oleh' => $aktor->id,
                    'catatan_terakhir' => $catatan ?: null,
                ]);

                return 'Disetujui koordinator' . ($catatan ? ". {$catatan}" : '');
            },
            function (Permohonan $p, RiwayatPermohonan $r) use ($aktor) {
                if ($this->perluBa($p)) {
                    // gagal render = exception = seluruh transaksi batal, status tidak jadi Selesai
                    $this->beritaAcara->simpan($p, $aktor, $r);
                }
                // Step 7: notifikasi WhatsApp
            });
    }

    public function tandaiDikabari(Permohonan $p, User $aktor, bool $sudah): void
    {
        $this->jalankan($p, $aktor, 'kabari', function (Permohonan $p) use ($sudah) {
            if ($sudah && $p->notif_wa_at !== null) {
                $this->gagal('Berkas ini sudah ditandai dikabari.');
            }
            if (! $sudah && $p->notif_wa_at === null) {
                $this->gagal('Berkas ini belum ditandai dikabari.');
            }

            $p->notif_wa_at = $sudah ? now() : null;

            return $sudah ? 'Pemohon sudah dikabari oleh loket' : 'Tanda dikabari dibatalkan oleh loket';
        });
    }

    private function perluBa(Permohonan $p): bool
    {
        return (bool) (config('plotting.hasil_validasi')[$p->hasil_validasi] ?? false);
    }

    /** Kunci baris, cek policy terhadap data terbaru, ubah, catat riwayat: semua dalam satu transaksi. */
    private function jalankan(Permohonan $p, User $aktor, string $ability, Closure $ubah, ?Closure $setelah = null): void
    {
        DB::transaction(function () use ($p, $aktor, $ability, $ubah, $setelah) {
            $kunci = Permohonan::whereKey($p->getKey())->lockForUpdate()->firstOrFail();
            Gate::forUser($aktor)->authorize($ability, $kunci);

            $catatan = $ubah($kunci);
            $kunci->save();

            $riwayat = $kunci->riwayat()->create([
                'user_id' => $aktor->id,
                'aktor' => $aktor->name,
                'status' => $kunci->status,
                'catatan' => $catatan ?: null,
            ]);

            if ($setelah) {
                $setelah($kunci, $riwayat);
            }
        });
    }

    /** Pindahkan file dari tmp-upload ke folder permohonan, cek ulang isi file. */
    private function lampirkan(Permohonan $p, RiwayatPermohonan $r, User $aktor, string $jenis, array $paths, array $nama): void
    {
        $disk = Storage::disk('local');

        foreach (array_values($paths) as $tmp) {
            // hanya terima file dari folder upload sementara (cegah path disisipkan lewat state Livewire)
            if (! is_string($tmp) || ! str_starts_with($tmp, 'tmp-upload/') || str_contains($tmp, '..') || ! $disk->exists($tmp)) {
                continue;
            }

            $mime = $disk->mimeType($tmp);
            if (! in_array($mime, self::MIME_LAMPIRAN, true)) {
                $disk->delete($tmp);
                $this->gagal('Jenis file tidak diizinkan. Gunakan PDF, JPG, atau PNG.');
            }

            $tujuan = "permohonan/{$p->tahun}/{$p->id}/" . basename($tmp);
            $disk->move($tmp, $tujuan);

            $p->lampiran()->create([
                'riwayat_id' => $r->id,
                'jenis' => $jenis,
                'disk' => 'local',
                'path' => $tujuan,
                'nama_asli' => NamaFile::aman($nama[$tmp] ?? basename($tmp)),
                'mime' => $mime,
                'ukuran' => $disk->size($tujuan),
                'uploaded_by' => $aktor->id,
            ]);
        }
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['aksi' => $pesan]);
    }
}
