<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $disk = Storage::disk('local');
    foreach ($disk->files('tmp-upload') as $f) {
        if ($disk->lastModified($f) < now()->subDay()->getTimestamp()) {
            $disk->delete($f);
        }
    }
})->daily()->name('bersihkan-tmp-upload');
