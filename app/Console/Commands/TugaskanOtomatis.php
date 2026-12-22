<?php

namespace App\Console\Commands;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TugaskanOtomatis extends Command
{
    protected $signature = 'plotting:tugaskan-otomatis {--uji : Hanya tampilkan rencana, tidak menyimpan}';

    protected $description = 'Berkas berstatus BARU dibagi rata ke petugas aktif di wilayahnya dan langsung berstatus DIKERJAKAN';

    public function handle(): int
    {
        $petugas = User::where('role', 'PETUGAS')->where('is_active', true)
            ->withCount(['tugas as beban' => fn ($q) => $q->aktif()])
            ->get()
            ->groupBy('wilayah_id');

        $rencana = [];
        $dilewati = [];

        foreach (Wilayah::orderBy('kode')->get() as $w) {
            $ids = Permohonan::where('wilayah_id', $w->id)->where('status', S::Baru)->orderBy('id')->pluck('id');
            if ($ids->isEmpty()) {
                continue;
            }

            $daftar = $petugas->get($w->id, collect());
            if ($daftar->isEmpty()) {
                $dilewati[] = [$w->nama, $ids->count(), 'tidak ada petugas aktif'];
                continue;
            }

            $rencana[] = [$w, $daftar, $ids];
        }

        if ($rencana) {
            $this->table(['Wilayah', 'Petugas aktif (berkas aktif sekarang)', 'Berkas BARU'],
                array_map(fn ($r) => [
                    $r[0]->nama,
                    $r[1]->map(fn ($u) => "{$u->name} ({$u->beban})")->join(', '),
                    $r[2]->count(),
                ], $rencana));
        }
        if ($dilewati) {
            $this->warn('Dilewati:');
            $this->table(['Wilayah', 'Berkas BARU', 'Keterangan'], $dilewati);
        }
        if (! $rencana) {
            $this->info('Tidak ada berkas yang perlu diproses.');

            return self::SUCCESS;
        }
        if ($this->option('uji')) {
            $this->info('Mode uji: tidak ada yang disimpan.');

            return self::SUCCESS;
        }
        if (! $this->confirm('Bagi rata ke petugas dan langsung set DIKERJAKAN?', true)) {
            return self::SUCCESS;
        }

        $hasil = [];
        foreach ($rencana as [$w, $daftar, $ids]) {
            $beban = $daftar->mapWithKeys(fn ($u) => [$u->id => (int) $u->beban])->all();

            foreach ($ids as $id) {
                // pilih yang paling sedikit berkas aktifnya; kalau seri, diacak
                $min = min($beban);
                $kandidat = array_keys(array_filter($beban, fn ($b) => $b === $min));
                $pt = $daftar->firstWhere('id', $kandidat[array_rand($kandidat)]);

                $dipakai = DB::transaction(function () use ($id, $pt) {
                    $p = Permohonan::whereKey($id)->lockForUpdate()->first();
                    if (! $p || $p->status !== S::Baru) {
                        return false; // sudah ditangani koordinator di sela-sela
                    }

                    $p->forceFill([
                        'petugas_id' => $pt->id,
                        'ditugaskan_at' => now(),
                        'status' => S::Dikerjakan,
                    ])->save();

                    $p->riwayat()->create([
                        'user_id' => null,
                        'aktor' => 'Sistem',
                        'status' => S::Dikerjakan,
                        'catatan' => "Otomatis ditugaskan ke {$pt->name} dan langsung dikerjakan",
                    ]);

                    return true;
                });

                if ($dipakai) {
                    $beban[$pt->id]++;
                    $hasil[$pt->name] = ($hasil[$pt->name] ?? 0) + 1;
                }
            }
        }

        $this->table(['Petugas', 'Berkas ditugaskan'], collect($hasil)->map(fn ($n, $nama) => [$nama, $n])->values());
        $this->info('Selesai: ' . array_sum($hasil) . ' berkas ditugaskan.');

        return self::SUCCESS;
    }
}
