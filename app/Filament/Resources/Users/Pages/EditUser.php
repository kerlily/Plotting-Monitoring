<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = auth()->user();

        // tidak bisa menurunkan role / menonaktifkan diri sendiri
        if ($this->record->is($actor)) {
            $data['role'] = $actor->role;
            $data['is_active'] = true;
            $data['wilayah_id'] = $actor->wilayah_id;

            return $data;
        }

        return CreateUser::amankan($data, $actor, $this->record);
    }

    protected function afterSave(): void
{
    if (! $this->record->is_active && ($n = $this->record->tugas()->aktif()->count())) {
        Notification::make()->warning()
            ->title("Akun dinonaktifkan, tapi masih memegang {$n} berkas aktif")
            ->body('Minta koordinator mengganti petugas pada berkas tersebut.')
            ->persistent()->send();
    }
}
}
