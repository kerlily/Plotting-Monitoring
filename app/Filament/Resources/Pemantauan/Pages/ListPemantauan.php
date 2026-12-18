<?php

namespace App\Filament\Resources\Pemantauan\Pages;

use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Pemantauan\PemantauanResource;
use App\Models\Permohonan;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPemantauan extends ListRecords
{
    protected static string $resource = PemantauanResource::class;

    public function getTabs(): array
    {
        $belum = Permohonan::where('status', S::Selesai)->whereNull('notif_wa_at')->count();

        return [
            'belum' => Tab::make('Selesai, belum dikabari')
                ->badge($belum ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', S::Selesai)->whereNull('notif_wa_at')),
            'sudah' => Tab::make('Selesai, sudah dikabari')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', S::Selesai)->whereNotNull('notif_wa_at')),
            'proses' => Tab::make('Dalam proses')
                ->modifyQueryUsing(fn (Builder $query) => $query->aktif()),
            'semua' => Tab::make('Semua'),
        ];
    }
}
