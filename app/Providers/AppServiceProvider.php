<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('form-publik', function (Request $r) {
            $tolak = fn () => back()->withInput()->withErrors([
                'umum' => 'Terlalu banyak percobaan dari jaringan Anda. Coba lagi beberapa menit lagi.',
            ]);

            return [
                Limit::perMinute(5)->by('m:' . $r->ip())->response($tolak),
                Limit::perHour(30)->by('j:' . $r->ip())->response($tolak),
            ];
        });
        RateLimiter::for('lacak-publik', function (Request $r) {
            $tolak = fn () => back()->withInput($r->only('nomor_berkas'))->withErrors([
                'umum' => 'Terlalu banyak percobaan dari jaringan Anda. Coba lagi beberapa menit lagi.',
            ]);

            return [
                Limit::perMinute(10)->by('lm:' . $r->ip())->response($tolak),
                Limit::perHour(60)->by('lj:' . $r->ip())->response($tolak),
            ];
        });
    }
}
