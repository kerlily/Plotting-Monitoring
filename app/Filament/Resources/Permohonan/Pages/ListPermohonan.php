<?php

namespace App\Filament\Resources\Permohonan\Pages;

use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Models\Permohonan;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPermohonan extends ListRecords
{
    protected static string $resource = PermohonanResource::class;

    public function getTabs(): array
    {
        $u = auth()->user();

        $tabs = [
            'proses' => Tab::make('Dalam proses')
                ->modifyQueryUsing(fn (Builder $query) => $query->aktif()),
        ];

        // hanya yang berhak mengirim WA yang melihat tab ini
        if ($u->isKoordinator() || $u->isPetugas()) {
            $belumDiberiTahu = fn (Builder $query) => $query
                ->where('status', S::Selesai)
                ->whereNull('notif_wa_at');

            $jumlah = $belumDiberiTahu(Permohonan::visibleTo($u))->count();

            $tabs['belum_wa'] = Tab::make('Belum diberi tahu')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->badge($jumlah ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing($belumDiberiTahu);
        }

        $tabs['selesai'] = Tab::make('Selesai')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', S::Selesai));
        $tabs['semua'] = Tab::make('Semua');

        return $tabs;
    }
}
