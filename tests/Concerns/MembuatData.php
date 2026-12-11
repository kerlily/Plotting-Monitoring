<?php

namespace Tests\Concerns;

use App\Actions\BuatPermohonan;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Permohonan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

trait MembuatData
{
    protected function wilayah(string $kode): Wilayah
    {
        return Wilayah::where('kode', $kode)->firstOrFail();
    }

    protected function desaDi(Wilayah $w, string $nama = 'DESA TEST'): Desa
    {
        $kec = Kecamatan::firstOrCreate(['nama' => "KEC {$w->kode}"], ['wilayah_id' => $w->id]);

        return Desa::firstOrCreate(
            ['kecamatan_id' => $kec->id, 'nama' => $nama],
            ['kode' => '1132' . str_pad((string) (Desa::count() + 1), 4, '0', STR_PAD_LEFT)],
        );
    }

    protected function user(string $role, ?Wilayah $w = null, bool $aktif = true): User
    {
        return User::create([
            'nip' => (string) (1000 + User::count()),
            'name' => "{$role} " . (User::count() + 1),
            'password' => 'rahasia-12345',
            'role' => $role,
            'wilayah_id' => $role === 'ADMIN' ? null : $w?->id,
            'is_active' => $aktif,
        ]);
    }

    protected function ajukan(Wilayah $w, array $ubah = [], string $namaDesa = 'DESA TEST'): Permohonan
    {
        Storage::fake('local');
        $desa = $this->desaDi($w, $namaDesa);

        $data = array_merge([
            'nama_pemohon' => 'Budi',
            'nama_kuasa' => 'Notaris A',
            'nomor_wa' => '6281234567890',
            'wilayah_id' => $w->id,
            'kecamatan_id' => $desa->kecamatan_id,
            'desa_id' => $desa->id,
            'jenis_hak' => 'Hak Milik',
            'nomor_hak' => str_pad((string) (Permohonan::count() + 1), 5, '0', STR_PAD_LEFT),
            'nomor_su' => '00456',
            'tahun_su' => 2020,
            'keperluan' => 'Jual Beli',
        ], $ubah);

        return app(BuatPermohonan::class)(
            $data,
            UploadedFile::fake()->create('su.pdf', 50, 'application/pdf'),
            UploadedFile::fake()->create('koordinat.pdf', 50, 'application/pdf'),
        );
    }
}
