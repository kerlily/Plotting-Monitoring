<?php

namespace App\Filament\Resources\MonitoringUkur\Pages;

use App\Filament\Resources\MonitoringUkur\MonitoringUkurResource;
use Filament\Resources\Pages\ViewRecord;
use App\Actions\AlurSuratTugas;
use App\Models\SuratTugas;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;

class ViewMonitoringUkur extends ViewRecord
{
    protected static string $resource = MonitoringUkurResource::class;


    protected function getHeaderActions(): array
    {
        $koordinator = fn (SuratTugas $record): bool => $record->giliranKoordinator(auth()->user());

        return [
            Action::make('periksa')->label('Selesai Diperiksa')->icon('heroicon-o-check-circle')->color('success')
                ->visible(fn (SuratTugas $record): bool => $record->giliranPemetaan(auth()->user()))
                ->schema(AlurSuratTugas::isian('Catatan (opsional)', false))
                ->action(function (array $data, SuratTugas $record) {
                    app(AlurSuratTugas::class)->periksa($record, auth()->user(), $data);
                    Notification::make()->success()->title('Diteruskan ke koordinator')->send();
                }),
            Action::make('revisi')->label('Minta Revisi')->icon('heroicon-o-arrow-uturn-left')->color('warning')
                ->visible($koordinator)
                ->schema(fn (SuratTugas $record): array => [
                    Radio::make('tujuan')->label('Kirim revisi ke')->required()
                        ->options(AlurSuratTugas::tujuanRevisi($record)),
                    ...AlurSuratTugas::isian('Apa yang perlu direvisi'),
                ])
                ->action(function (array $data, SuratTugas $record) {
                    app(AlurSuratTugas::class)->revisi($record, auth()->user(), $data);
                    Notification::make()->success()->title('Revisi dikirim')->send();
                }),
            Action::make('acc')->label('ACC Selesai')->icon('heroicon-o-check-badge')->color('success')
                ->visible($koordinator)
                ->requiresConfirmation()
                ->action(function (SuratTugas $record) {
                    app(AlurSuratTugas::class)->acc($record, auth()->user());
                    Notification::make()->success()->title('Tugas selesai')->send();
                }),
        ];
    }
}
