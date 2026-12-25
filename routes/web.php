<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/demo/selesai', [DemoController::class, 'finish'])->name('demo.finish');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('not-demo')->name('profile.update');
    Route::post('/profile/budget', [ProfileController::class, 'updateBudget'])->name('profile.budget.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('not-demo')->name('profile.destroy');
    Route::post('/telegram/connect', [TelegramController::class, 'connect'])->middleware('not-demo')->name('telegram.connect');
    Route::put('/telegram', [TelegramController::class, 'update'])->name('telegram.update');
    Route::delete('/telegram', [TelegramController::class, 'disconnect'])->name('telegram.disconnect');
    Route::post('/telegram/report', [TelegramController::class, 'sendReport'])->middleware('throttle:10,1')->name('telegram.report');
    Route::get('transactions/export/csv', [TransactionController::class, 'exportCsv'])->name('transactions.export.csv');
    Route::get('transactions/export/pdf', [TransactionController::class, 'exportPdf'])->name('transactions.export.pdf');
    Route::post('transactions/import', [TransactionController::class, 'importCsv'])->name('transactions.import');
    Route::resource('transactions', TransactionController::class);
    Route::resource('wallets', WalletController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show']);
});

Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

Route::post('/demo', [DemoController::class, 'start'])->middleware(['guest', 'throttle:guest-forms'])->name('demo.start');

// Dipanggil oleh server Telegram, diamankan dengan secret di header
Route::post('/telegram/webhook', [TelegramController::class, 'webhook'])->name('telegram.webhook');

Route::get('/set-locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'id'])) {
        session(['locale' => $locale]);

        // Notifikasi Telegram ikut bahasa yang dipilih
        if ($user = auth()->user()) {
            $user->forceFill(['telegram_settings' => [...$user->telegramSettings(), 'locale' => $locale]])->save();
        }
    }
    return redirect()->back();
})->name('set-locale');

require __DIR__.'/auth.php';

// Supaya halaman 404 ikut bahasa yang dipilih pengunjung
Route::fallback(fn () => abort(404));
