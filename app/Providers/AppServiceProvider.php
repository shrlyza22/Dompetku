<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        // Form yang bisa dipakai tanpa login dibatasi per alamat IP
        RateLimiter::for('guest-forms', function (Request $request) {
            $tooMany = fn () => back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['email' => __('Terlalu banyak percobaan. Coba lagi nanti.')]);
            $key = $request->path().'|'.$request->ip();

            return [
                Limit::perMinute(5)->by('minute|'.$key)->response($tooMany),
                Limit::perHour(20)->by('hour|'.$key)->response($tooMany),
            ];
        });
    }
}
