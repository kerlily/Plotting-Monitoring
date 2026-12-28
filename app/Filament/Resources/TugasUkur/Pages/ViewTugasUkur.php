<?php

namespace App\Filament\Resources\TugasUkur\Pages;

use App\Actions\AlurSuratTugas;
use App\Filament\Resources\TugasUkur\TugasUkurResource;
use App\Models\SuratTugas;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewTugasUkur extends ViewRecord
{
    protected static string $resource = TugasUkurResource::class;

    protected function getHeaderActions(): array
    {
                $giliran = fn (SuratTugas $record): bool => $record->status === 'AKTIF' && $record->tahap_di === 'UKUR';

        return [
            Action::make('progres')->label('Tambah Progres')->icon('heroicon-o-pencil-square')
                ->visible($giliran)
                ->schema(AlurSuratTugas::isian('Catatan progres'))
                ->action(function (array $data, SuratTugas $record) {
                    app(AlurSuratTugas::class)->progres($record, auth()->user(), $data);
                    Notification::make()->success()->title('Progres dicatat')->send();
                }),
            Action::make('selesai')->label('Selesai')->icon('heroicon-o-check-circle')->color('success')
                ->visible($giliran)
                ->requiresConfirmation()
                ->modalDescription('Setelah selesai, tugas tidak bisa diubah lagi dan muncul di dasbor Kasi.')
                ->action(function (SuratTugas $record) {
                    app(AlurSuratTugas::class)->selesai($record, auth()->user());
                    Notification::make()->success()->title('Tugas selesai')->send();
                }),
        ];
    }
}
