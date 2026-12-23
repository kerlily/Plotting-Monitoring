<?php

namespace App\Filament\Resources\SuratTugas\Pages;

use App\Filament\Resources\SuratTugas\SuratTugasResource;
use App\Models\SuratTugas;
use Filament\Resources\Pages\EditRecord;

class EditSuratTugas extends EditRecord
{
    protected static string $resource = SuratTugasResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (! in_array($data['jenis_tugas'], SuratTugas::JENIS_TUGAS, true)) {
            $data['jenis_tugas_lain'] = $data['jenis_tugas'];
            $data['jenis_tugas'] = 'Lainnya';
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return SuratTugasResource::rapikan($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
