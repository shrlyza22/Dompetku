<?php

use App\Services\DemoAccount;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('telegram:notify')->hourly()->withoutOverlapping();

// Akun demo juga dibersihkan setiap kali ada pengunjung baru yang mencoba demo
Schedule::call(fn () => DemoAccount::deleteExpired())->hourly()->name('hapus-akun-demo');
