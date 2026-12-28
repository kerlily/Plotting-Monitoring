<?php

namespace App\Actions;

use App\Models\CatatanTugas;
use App\Models\SuratTugas;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Illuminate\Support\Facades\DB;

/** Semua perubahan pada tugas ukur lewat sini, supaya izinnya selalu dicek. */
class AlurSuratTugas
{
    private const EKSTENSI = 'pdf,jpg,jpeg,png,dwg,dxf,doc,docx,xls,xlsx,csv,txt,zip,rar,kml,kmz';

    /** Isian teks + file opsional, dipakai untuk progres, revisi, dan balasan. */
    public static function isian(string $label, bool $wajib = true): array
    {
        return [
            Textarea::make('isi')->label($label)->required($wajib)->rows(4)->maxLength(2000),
            FileUpload::make('file_path')->label('File (opsional, maks. 10 MB)')
                ->disk('local')->directory('surat-tugas')
                ->storeFileNamesIn('file_nama')
                ->maxSize(10240)
                ->rules(['extensions:' . self::EKSTENSI])
                ->previewable(false),
        ];
    }

       public static function tujuanRevisi(SuratTugas $s): array
    {
        $pilihan = ['UKUR_LANGSUNG' => 'Petugas ukur, lalu langsung kembali ke saya'];

        if (self::adaPemetaan($s)) {
            $pilihan['UKUR_PROSEDUR'] = 'Petugas ukur, lalu lewat petugas pemetaan dulu';
            $pilihan['PEMETAAN'] = 'Petugas pemetaan, lalu kembali ke saya';
        }

        return $pilihan;
    }

    private static function adaPemetaan(SuratTugas $s): bool
    {
        return User::where('role', 'PETUGAS')->where('wilayah_id', $s->wilayah_id)->where('is_active', true)->exists();
    }

    public function progres(SuratTugas $s, User $u, array $data): void
    {
        $this->pastikanPetugasUkur($s, $u);
        $this->catat($s, $u, 'PROGRES', $data);
    }

    public function selesai(SuratTugas $s, User $u): void
    {
        DB::transaction(function () use ($s, $u) {
            $this->pastikanPetugasUkur($s, $u);
            $ke = $s->langsung || ! self::adaPemetaan($s) ? 'KOORDINATOR' : 'PEMETAAN';

            $s->update(['tahap_di' => $ke, 'langsung' => false]);
            $this->catat($s, $u, 'SERAH', [], $ke);
        });
    }

    public function periksa(SuratTugas $s, User $u, array $data): void
    {
        DB::transaction(function () use ($s, $u, $data) {
            $s = SuratTugas::lockForUpdate()->findOrFail($s->id);
            abort_unless($s->giliranPemetaan($u), 403, 'Sudah diproses petugas lain.');

            $s->update(['tahap_di' => 'KOORDINATOR']);
            $this->catat($s, $u, 'PERIKSA', $data, 'KOORDINATOR');
        });
    }

    public function revisi(SuratTugas $s, User $u, array $data): void
    {
        DB::transaction(function () use ($s, $u, $data) {
            $s = SuratTugas::lockForUpdate()->findOrFail($s->id);
            $tujuan = $data['tujuan'];
            abort_unless($s->giliranKoordinator($u) && array_key_exists($tujuan, self::tujuanRevisi($s)), 403);

            $ke = $tujuan === 'PEMETAAN' ? 'PEMETAAN' : 'UKUR';
            $s->update(['tahap_di' => $ke, 'langsung' => $tujuan === 'UKUR_LANGSUNG']);
            $this->catat($s, $u, 'REVISI', $data, $ke);
        });
    }

    public function acc(SuratTugas $s, User $u): void
    {
        DB::transaction(function () use ($s, $u) {
            $s = SuratTugas::lockForUpdate()->findOrFail($s->id);
            abort_unless($s->giliranKoordinator($u), 403);

            $s->update(['status' => 'SELESAI', 'selesai_at' => now()]);
            $this->catat($s, $u, 'SELESAI', []);
        });
    }

    private function pastikanPetugasUkur(SuratTugas $s, User $u): void
    {
        $s->refresh();
        abort_unless(
            $u->bisaUkur() && $s->asisten_id === $u->id && $s->status === 'AKTIF' && $s->tahap_di === 'UKUR',
            403
        );
    }

    private function catat(SuratTugas $s, User $u, string $tipe, array $data, ?string $ke = null): void
    {
        $s->catatan()->create([
            'user_id' => $u->id,
            'tipe' => $tipe,
            'ke' => $ke,
            'isi' => $data['isi'] ?? null,
            'file_path' => $data['file_path'] ?? null,
            'file_nama' => $data['file_nama'] ?? null,
        ]);
    }
}
