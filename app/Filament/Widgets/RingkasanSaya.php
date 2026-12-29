<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use App\Models\SuratTugas;
use App\Models\User;
use App\Models\Wilayah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/** Angka penting untuk user yang sedang login. */
class RingkasanSaya extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $u = auth()->user();

        $stats = match ($u->role) {
            'PETUGAS' => $this->petugas($u),
            'KOORDINATOR' => $this->koordinator($u),
            'KASI' => $this->kasi($u),
            'LOKET' => $this->loket(),
            'ADMIN' => $this->admin(),
            'PENGELOLA_ST' => $this->operator($u),
            default => [],
        };

        // tugas rangkap
        if ($u->bisaUkur()) {
            $saya = SuratTugas::where('asisten_id', $u->id);
            $aktif = (clone $saya)->where('status', 'AKTIF')->where('tahap_di', 'UKUR');

            $stats[] = $this->angka('Tugas ukur saya', (clone $aktif)->count(), 'primary');
            $stats[] = $this->angka('Lewat 14 hari', $this->lewat(clone $aktif), 'danger');

            if ($u->role === 'PETUGAS_UKUR') {
                $stats[] = $this->angka('Selesai bulan ini', $this->bulanIni((clone $saya)->where('status', 'SELESAI')), 'success');
            }
        }

        if ($u->role !== 'PENGELOLA_ST' && $u->bisaKelolaSuratTugas()) {
            $stats[] = $this->angka('Surat tugas aktif', SuratTugas::where('wilayah_id', $u->wilayahDikelola->id)
                ->where('status', 'AKTIF')->count(), 'primary');
        }

        return $stats;
    }

    private function petugas(User $u): array
    {
        $saya = Permohonan::visibleTo($u);

        return [
            $this->angka('Berkas harus dikerjakan',
                (clone $saya)->whereIn('status', [S::Ditugaskan, S::Dikerjakan, S::Revisi])->count(), 'warning'),
            $this->angka('Hasil ukur perlu diperiksa', SuratTugas::where('wilayah_id', $u->wilayah_id ?? 0)
                ->where('status', 'AKTIF')->where('tahap_di', 'PEMETAAN')->count(), 'primary'),
            $this->angka('Selesai bulan ini', $this->bulanIni((clone $saya)->where('status', S::Selesai)), 'success'),
        ];
    }

    private function koordinator(User $u): array
    {
        $berkas = Permohonan::visibleTo($u);
        $surat = SuratTugas::where('wilayah_id', $u->wilayah_id ?? 0)->where('status', 'AKTIF');

        return [
            $this->angka('Belum ditugaskan', (clone $berkas)->where('status', S::Baru)->count(), 'danger'),
            $this->angka('Menunggu ACC saya',
                (clone $berkas)->where('status', S::Diperiksa)->count()
                + (clone $surat)->where('tahap_di', 'KOORDINATOR')->count(), 'primary')
                ->description('Plotting dan hasil ukur'),
            $this->angka('Ukur lewat 14 hari', $this->lewat((clone $surat)->where('tahap_di', 'UKUR')), 'danger'),
            $this->kuota($u->wilayah_id),
        ];
    }

    private function kasi(User $u): array
    {
        return [
            $this->angka('Plotting selesai bulan ini',
                $this->bulanIni(Permohonan::visibleTo($u)->where('status', S::Selesai)), 'success'),
            $this->angka('Surat tugas selesai bulan ini', $this->bulanIni(
                SuratTugas::where('wilayah_id', $u->wilayah_id ?? 0)->where('status', 'SELESAI')), 'success'),
            $this->kuota($u->wilayah_id),
        ];
    }

    private function loket(): array
    {
        $selesai = Permohonan::where('status', S::Selesai);

        return [
            $this->angka('Pemohon belum dikabari', (clone $selesai)->whereNull('notif_wa_at')->count(), 'danger'),
            $this->angka('Selesai bulan ini', $this->bulanIni(clone $selesai), 'success'),
        ];
    }

    private function admin(): array
    {
        $plotting = Permohonan::where('status', '!=', S::Selesai);
        $selesai = Permohonan::where('status', S::Selesai);
        $surat = SuratTugas::where('status', 'AKTIF');

        return [
            // plotting
            $this->angka('Plotting aktif', (clone $plotting)->count(), 'warning'),
            $this->angka('Belum ditugaskan', (clone $plotting)->where('status', S::Baru)->count(), 'danger'),
            $this->angka('Plotting selesai bulan ini', $this->bulanIni(clone $selesai), 'success'),
            $this->angka('Pemohon belum dikabari', (clone $selesai)->whereNull('notif_wa_at')->count(), 'danger'),
            // surat tugas
            $this->angka('Surat tugas aktif', (clone $surat)->count(), 'primary'),
            $this->angka('Ukur lewat 14 hari', $this->lewat((clone $surat)->where('tahap_di', 'UKUR')), 'danger'),
            $this->angka('Surat tugas selesai bulan ini',
                $this->bulanIni(SuratTugas::where('status', 'SELESAI')), 'success'),
            $this->kuota(null),
            // akun
            $this->angka('User aktif', User::where('is_active', true)->count(), 'primary'),
            $this->wilayahKosong('Wilayah tanpa Kasi', fn ($q) => $q
                ->whereDoesntHave('users', fn ($u) => $u->where('role', 'KASI')->where('is_active', true))),
            $this->wilayahKosong('Wilayah tanpa Koordinator', fn ($q) => $q
                ->whereDoesntHave('users', fn ($u) => $u->where('role', 'KOORDINATOR')->where('is_active', true))),
            $this->wilayahKosong('Wilayah tanpa Operator', fn ($q) => $q
                ->whereDoesntHave('pengelolaSt', fn ($u) => $u->where('is_active', true))),
        ];
    }

    private function wilayahKosong(string $label, \Closure $saring): Stat
    {
        $nama = Wilayah::query()->tap($saring)->orderBy('kode')->pluck('nama');

        return $this->angka($label, $nama->count(), 'danger')
            ->description($nama->isEmpty() ? 'Semua sudah terisi' : $nama->implode(', '));
    }

    private function operator(User $u): array
    {
        $surat = SuratTugas::where('wilayah_id', $u->wilayahDikelola?->id ?? 0);
        $aktif = (clone $surat)->where('status', 'AKTIF');

        return [
            $this->angka('Surat tugas aktif', (clone $aktif)->count(), 'primary'),
            $this->angka('Lewat 14 hari', $this->lewat((clone $aktif)->where('tahap_di', 'UKUR')), 'danger'),
            $this->angka('Selesai bulan ini', $this->bulanIni((clone $surat)->where('status', 'SELESAI')), 'success'),
        ];
    }

    private function angka(string $label, int $n, string $warna): Stat
    {
        return Stat::make($label, $n)->color($n > 0 ? $warna : 'gray');
    }

    private function kuota(?int $wilayahId): Stat
    {
        $terisi = Permohonan::hariIni()->when($wilayahId, fn ($q) => $q->where('wilayah_id', $wilayahId))->count();
        $kuota = (int) Wilayah::when($wilayahId, fn ($q) => $q->whereKey($wilayahId))->sum('kuota_aktif');

        return Stat::make('Kuota hari ini', "{$terisi} / {$kuota}")
            ->color($terisi >= $kuota ? 'danger' : 'gray');
    }

    private function bulanIni(Builder $q): int
    {
        return $q->where('selesai_at', '>=', now()->startOfMonth())->count();
    }

    /** Sama dengan SuratTugas::terlambat(): lebih dari 14 hari kalender. */
    private function lewat(Builder $q): int
    {
        return $q->where('ditugaskan_at', '<', now()->startOfDay()->subDays(SuratTugas::BATAS_HARI))->count();
    }
}
