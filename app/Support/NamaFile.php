<?php

namespace App\Support;

use Illuminate\Support\Str;

class NamaFile
{
    public static function aman(?string $nama): string
    {
        $nama = Str::of(basename((string) $nama))
            ->replaceMatches('/[^\pL\pN ._()-]/u', '_')
            ->limit(150, '')
            ->toString();

        return $nama !== '' ? $nama : 'berkas';
    }
}
