<?php

namespace App\Filament\Widgets;

/** Admin: posisi surat tugas, berdampingan dengan status plotting. */
class GrafikPosisiSurat extends GrafikPosisi
{
    protected static ?int $sort = 4;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'ADMIN'
            && array_sum((new static)->getData()['datasets'][0]['data']) > 0;
    }

    protected function plotting(): bool
    {
        return false;
    }
}
