<?php

namespace App\Filament\Resources\Permohonan\Pages;

use App\Enums\StatusPermohonan as S;
use App\Filament\Resources\Permohonan\PermohonanResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPermohonan extends ListRecords
{
    protected static string $resource = PermohonanResource::class;

    public function getTabs(): array
    {
        return [
            'proses' => Tab::make('Dalam proses')
                ->modifyQueryUsing(fn (Builder $query) => $query->aktif()),
            'selesai' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', S::Selesai)),
            'semua' => Tab::make('Semua'),
        ];
    }
}
