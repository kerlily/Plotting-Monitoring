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

        // hasil akhir yang dilihat pemohon: tolak | batas | valid | lain (selesai tanpa berita acara) | null (belum selesai)
        $akhir = null;
        if ($sekarang === 3) {
            $akhir = match (true) {
                $p->ditolak() => 'tolak',
                $p->hasil_validasi === 'Penataan Batas' => 'batas',
                $perluBa => 'valid',
                default => 'lain',
            };
        }

        $pesanSelesai = match ($akhir) {
            'tolak' => config('plotting.lacak.pesan_tolak'),
            'valid', 'batas' => config('plotting.lacak.pesan_selesai'),
            default => config('plotting.lacak.pesan_selesai_tanpa_ba'),
        };

        $linimasa = array_map(function (array $t) use ($akhir) {
            if ($t['nama'] === 'Selesai') {
                $t['keterangan'] = match ($akhir) {
                    'tolak' => 'Permohonan tidak dapat diproses',
                    'batas' => 'Selesai dengan penataan batas',
                    default => $t['keterangan'],
                };
            }

            return $t;
        }, StatusPublik::linimasa($p->riwayat()->reorder('id')->get(), $sekarang));

        return response()->view('publik.lacak', [
            'nomor' => $p->nomor_berkas,
            'p' => $p,
            'lokasi' => Str::title($p->desa->nama) . ', Kec. ' . Str::title($p->kecamatan->nama),
            'sekarang' => $sekarang,
            'akhir' => $akhir,
            // deskripsi hanya untuk hasil yang memang ditulis petugas untuk pemohon
            'deskripsi' => in_array($akhir, ['tolak', 'batas'], true) ? $p->deskripsi_hasil : null,
            'linimasa' => $linimasa,
            'pesanSelesai' => $pesanSelesai,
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
