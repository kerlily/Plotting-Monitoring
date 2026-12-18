<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return self::amankan($data, auth()->user());
    }

    public static function amankan(array $data, User $actor): array
    {
        // role harus termasuk yang boleh diberikan oleh pembuat
        abort_unless(array_key_exists($data['role'] ?? '', $actor->roleYangBolehDiatur()), 403);

        if ($actor->isKasi()) {
            $data['wilayah_id'] = $actor->wilayah_id; // Kasi tidak bisa memilih wilayah lain
        }

        // admin dan loket tidak terikat wilayah
        if (in_array($data['role'] ?? null, ['ADMIN', 'LOKET'], true)) {
            $data['wilayah_id'] = null;
        }

        return $data;
    }
}
