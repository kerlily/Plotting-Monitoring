<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusPermohonan: string implements HasLabel, HasColor
{
    case Baru = 'BARU';
    case Ditugaskan = 'DITUGASKAN';
    case Dikerjakan = 'DIKERJAKAN';
    case Diperiksa = 'DIPERIKSA';
    case Revisi = 'REVISI';
    case Selesai = 'SELESAI';

    public function getLabel(): string
    {
        return match ($this) {
            self::Baru => 'Menunggu Penugasan',
            self::Ditugaskan => 'Ditugaskan',
            self::Dikerjakan => 'Dikerjakan',
            self::Diperiksa => 'Diperiksa Koordinator',
            self::Revisi => 'Revisi',
            self::Selesai => 'Selesai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Baru => 'info',
            self::Ditugaskan, self::Dikerjakan => 'warning',
            self::Diperiksa => 'primary',
            self::Revisi => 'danger',
            self::Selesai => 'success',
        };
    }

    /** Status yang dihitung ke kuota wilayah. */
    public static function aktif(): array
    {
        return array_filter(self::cases(), fn (self $s) => $s !== self::Selesai);
    }
}
