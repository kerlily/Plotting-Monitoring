<?php

namespace App\Actions;

use App\Enums\StatusPermohonan;
use App\Models\Permohonan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Support\NamaFile;

class BuatPermohonan
{
    /** $penginput diisi kalau diinput pegawai dari panel; null = form publik. */
    public function __invoke(array $data, UploadedFile $su, UploadedFile $koordinat, ?User $penginput = null): Permohonan
    {
        $tersimpan = [];

        try {
            return DB::transaction(function () use ($data, $su, $koordinat, $penginput, &$tersimpan) {
                // 1. Kunci baris wilayah: submit lain ke wilayah ini menunggu sampai transaksi selesai
                $wilayah = Wilayah::whereKey($data['wilayah_id'])->lockForUpdate()->firstOrFail();

                // Kuota hanya untuk form publik (input pegawai bebas). Yang dihitung semua permohonan masuk hari ini, selesai atau belum
                $hariIni = Permohonan::where('wilayah_id', $wilayah->id)->hariIni()->count();
                if (! $penginput && $hariIni >= $wilayah->kuota_aktif) {
                    throw ValidationException::withMessages([
                        'wilayah_id' => "Kuota {$wilayah->nama} hari ini sudah penuh ({$hariIni}/{$wilayah->kuota_aktif}). "
                            . 'Silakan ajukan kembali besok.',
                    ]);
                }

                // 2. Cegah permohonan ganda untuk hak yang sama
                $ganda = Permohonan::aktif()->where([
                    'desa_id' => $data['desa_id'],
                    'jenis_hak' => $data['jenis_hak'],
                    'nomor_hak' => $data['nomor_hak'],
                ])->first();
                if ($ganda) {
                    throw ValidationException::withMessages([
                        'nomor_hak' => "{$data['jenis_hak']} No. {$data['nomor_hak']} di desa ini masih diproses "
                            . "dengan nomor berkas {$ganda->nomor_berkas}.",
                    ]);
                }

                // 3. Nomor berkas dari counter yang dikunci
                $tahun = (int) now()->year;
                DB::table('nomor_berkas')->insertOrIgnore(['tahun' => $tahun, 'terakhir' => 0]);
                $urut = (int) DB::table('nomor_berkas')->where('tahun', $tahun)->lockForUpdate()->value('terakhir') + 1;
                DB::table('nomor_berkas')->where('tahun', $tahun)->update(['terakhir' => $urut]);

                // 4. Simpan permohonan (status diset eksplisit, bukan dari input)
                $p = new Permohonan($data + [
                    'tahun' => $tahun,
                    'nomor_urut' => $urut,
                    'nomor_berkas' => sprintf('PLOT/%05d/%d', $urut, $tahun),
                ]);
                $p->status = StatusPermohonan::Baru;
                $p->tanpa_kuota = $penginput !== null;
                $p->save();

                // 5. File: nama acak, folder privat
                foreach (['SU' => $su, 'KOORDINAT' => $koordinat] as $jenis => $file) {
                    $path = $file->store("permohonan/{$tahun}/{$p->id}", 'local');
                    $tersimpan[] = $path;

                    $p->lampiran()->create([
                        'jenis' => $jenis,
                        'disk' => 'local',
                        'path' => $path,
                        'nama_asli' => NamaFile::aman($file->getClientOriginalName()),
                        'mime' => $file->getMimeType(),
                        'ukuran' => $file->getSize(),
                        'uploaded_by' => $penginput?->id,
                    ]);
                }

                $p->riwayat()->create([
                    'user_id' => $penginput?->id,
                    'aktor' => $penginput?->name ?? 'Pemohon',
                    'status' => StatusPermohonan::Baru,
                    'catatan' => $penginput
                        ? 'Diinput pegawai di kantor, menunggu penugasan koordinator'
                        : 'Permohonan diterima, menunggu penugasan koordinator',
                ]);

             // 6. Bagi rata ke petugas aktif di wilayah ini: yang berkas aktifnya paling sedikit, seri diacak
            if (config('plotting.auto_tugas')) {
                $petugas = User::where('role', 'PETUGAS')->where('is_active', true)
                    ->where('wilayah_id', $wilayah->id)
                    ->withCount(['tugas as beban' => fn ($q) => $q->aktif()])
                    ->get()
                    ->shuffle()
                    ->sortBy('beban')
                    ->first();

                if ($petugas) {
                    $p->forceFill([
                        'petugas_id' => $petugas->id,
                        'ditugaskan_at' => now(),
                        'status' => StatusPermohonan::Ditugaskan,
                    ])->save();

                    $p->riwayat()->create([
                        'user_id' => null,
                        'aktor' => 'Sistem',
                        'status' => StatusPermohonan::Ditugaskan,
                        'catatan' => 'Otomatis ditugaskan ke ' . $petugas->name,
                    ]);
                }
            }
                return $p;
            });
        } catch (\Throwable $e) {
            // transaksi batal, jadi file yang sudah tertulis ikut dihapus
            foreach ($tersimpan as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }
}
