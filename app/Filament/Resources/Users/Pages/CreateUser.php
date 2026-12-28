<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Models\Wilayah;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return self::amankan($data, auth()->user());
    }

    protected function afterCreate(): void
    {
        self::aturPengelola($this->record, (bool) ($this->data['jadi_pengelola_st'] ?? false));
    }

    /** Simpan centang "Pengelola Surat Tugas" ke wilayahnya. */
    public static function aturPengelola(User $u, bool $dicentang): void
    {
        if (! auth()->user()->isAdmin() || ! in_array($u->role, UserForm::BISA_JADI_PENGELOLA, true)) {
            return;
        }

        Wilayah::where('pengelola_st_id', $u->id)->update(['pengelola_st_id' => null]);

        if ($dicentang && $u->wilayah_id) {
            Wilayah::whereKey($u->wilayah_id)->update(['pengelola_st_id' => $u->id]);
        }
    }

    public static function amankan(array $data, User $actor, ?User $target = null): array
    {
        // role harus termasuk yang boleh diberikan oleh pembuat
        abort_unless(array_key_exists($data['role'] ?? '', $actor->roleYangBolehDiatur()), 403);

        if ($actor->isKasi()) {
            $data['wilayah_id'] = $actor->wilayah_id; // Kasi tidak bisa memilih wilayah lain
        }

        // admin, loket, dan petugas ukur tidak terikat wilayah
        if (in_array($data['role'] ?? null, ['ADMIN', 'LOKET', 'PETUGAS_UKUR'], true)) {
            $data['wilayah_id'] = null;
        }

        self::batasiKoordinator($data, $target);

        return $data;
    }

    /** Hanya boleh ada 1 koordinator aktif per wilayah. */
    private static function batasiKoordinator(array $data, ?User $target): void
    {
        $wilayah = $data['wilayah_id'] ?? null;

        if (($data['role'] ?? null) !== 'KOORDINATOR' || ! ($data['is_active'] ?? true) || ! $wilayah) {
            return;
        }

        // data lama yang tidak berubah tetap boleh disimpan (mis. hanya ganti nama/password)
        if ($target?->isKoordinator() && $target->is_active && $target->wilayah_id == $wilayah) {
            return;
        }

        $lain = User::where('role', 'KOORDINATOR')->where('is_active', true)
            ->where('wilayah_id', $wilayah)
            ->when($target, fn ($q) => $q->whereKeyNot($target->id))
            ->orderBy('id')->first();

        if ($lain) {
            throw ValidationException::withMessages([
                'data.role' => "Wilayah ini sudah punya koordinator aktif: {$lain->name}. Nonaktifkan dulu akun itu.",
            ]);
        }
    }
}
