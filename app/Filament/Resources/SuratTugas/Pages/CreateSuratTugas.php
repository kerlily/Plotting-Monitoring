<?php

namespace App\Filament\Resources\SuratTugas\Pages;

use App\Filament\Resources\SuratTugas\SuratTugasResource;
use App\Models\SuratTugas;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Actions\Action;

class CreateSuratTugas extends CreateRecord
{
    protected static string $resource = SuratTugasResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $wilayahId = SuratTugasResource::wilayahId();
        $koordinator = SuratTugas::koordinator($wilayahId);

        if (! $koordinator) {
            Notification::make()->danger()->title('Belum ada koordinator aktif di wilayah ini')
                ->body('Minta admin menambahkannya dulu.')->persistent()->send();
            $this->halt();
        }

        $kasi = SuratTugas::kasi($wilayahId);

        return SuratTugasResource::rapikan($data) + [
            'wilayah_id' => $wilayahId,
            'dibuat_oleh' => auth()->id(),
            'bulan' => now()->month,
            'tahun' => now()->year,
            'koordinator_nama' => $koordinator->name,
            'koordinator_nip' => $koordinator->nip,
            'kasi_nama' => $kasi?->name,
            'kasi_nip' => $kasi?->nip,
        ];
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()->success()->persistent()
            ->title('Surat tugas tersimpan')
            ->actions([
                Action::make('cetak')->label('Buka PDF')->button()
                    ->url(route('surat-tugas.cetak', $this->record), true),
            ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
