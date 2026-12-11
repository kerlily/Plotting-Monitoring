<?php

namespace App\Http\Controllers;

use App\Models\Permohonan;
use App\Support\JamLayanan;
use App\Support\StatusPublik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LacakController extends Controller
{
    private const GAGAL = 'Nomor berkas atau 4 digit terakhir nomor WA tidak cocok.';
    private const POLA = '/^PLOT\/\d{5}\/\d{4}$/';

    public function form(Request $request)
    {
        $nomor = strtoupper(trim((string) $request->query('nomor', '')));

        return view('publik.lacak', [
            'nomor' => preg_match(self::POLA, $nomor) ? $nomor : '',
            'p' => null,
        ]);
    }

    public function cari(Request $request)
    {
        $data = $request->validate([
            'website' => ['prohibited'], // honeypot
            'nomor_berkas' => ['required', 'string', 'max:30'],
            'kode' => ['required', 'digits:4'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus 4 angka.',
            'prohibited' => 'Permintaan ditolak.',
        ], ['nomor_berkas' => 'Nomor berkas', 'kode' => '4 digit terakhir nomor WA']);

        $nomor = strtoupper(preg_replace('/\s+/', '', $data['nomor_berkas']));
        $kunci = 'lacak:' . sha1($nomor); // dihitung walau nomornya tidak ada, supaya tidak bisa dipakai menebak

        if (RateLimiter::tooManyAttempts($kunci, 10)) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));

            return $this->gagal($request, "Terlalu banyak percobaan untuk nomor ini. Coba lagi dalam {$menit} menit.");
        }

        $p = preg_match(self::POLA, $nomor)
            ? Permohonan::where('nomor_berkas', $nomor)->first()
            : null;

        if (! $p || ! hash_equals(substr((string) $p->nomor_wa, -4), $data['kode'])) {
            RateLimiter::hit($kunci, 3600);

            return $this->gagal($request, self::GAGAL);
        }

        RateLimiter::clear($kunci);
        $p->loadMissing(['desa', 'kecamatan']);

        $sekarang = StatusPublik::indeks($p->status);
        $perluBa = (bool) (config('plotting.hasil_validasi')[$p->hasil_validasi] ?? false);

        return response()->view('publik.lacak', [
            'nomor' => $p->nomor_berkas,
            'p' => $p,
            'lokasi' => Str::title($p->desa->nama) . ', Kec. ' . Str::title($p->kecamatan->nama),
            'sekarang' => $sekarang,
            'linimasa' => StatusPublik::linimasa($p->riwayat()->reorder('id')->get(), $sekarang),
            'pesanSelesai' => config('plotting.lacak.' . ($perluBa ? 'pesan_selesai' : 'pesan_selesai_tanpa_ba')),
            'jadwal' => JamLayanan::jadwal(),
        ])->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function gagal(Request $request, string $pesan)
    {
        // hanya nomor berkas yang dikembalikan ke form, kode 4 digit tidak
        return back()->withInput($request->only('nomor_berkas'))->withErrors(['umum' => $pesan]);
    }
}
