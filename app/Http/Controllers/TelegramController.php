<?php

namespace App\Http\Controllers;

use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramNotifier;
use App\Services\Telegram\TelegramUpdateHandler;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TelegramController extends Controller
{
    // Buat kode sekali pakai lalu buka chat bot
    public function connect(Request $request)
    {
        abort_unless(TelegramClient::configured(), 404);

        $token = Str::random(40);

        $request->user()->forceFill([
            'telegram_link_token' => hash('sha256', $token),
            'telegram_link_expires_at' => now()->addMinutes(15),
            'telegram_settings' => [...$request->user()->telegramSettings(), 'locale' => app()->getLocale()],
        ])->save();

        return redirect()->away('https://t.me/'.ltrim(config('services.telegram.username'), '@').'?start='.$token);
    }

    // Simpan pilihan notifikasi
    public function update(Request $request)
    {
        $validated = $request->validate([
            'events' => 'array',
            'events.*' => [Rule::in(TelegramNotifier::EVENTS)],
            'hour' => 'required|integer|between:0,23',
        ]);

        $request->user()->forceFill(['telegram_settings' => [
            'events' => array_values($validated['events'] ?? []),
            'hour' => (int) $validated['hour'],
            'locale' => app()->getLocale(),
        ]])->save();

        return redirect()->to(route('profile.edit').'#telegram')->with('success', __('Pilihan notifikasi disimpan!'));
    }

    public function disconnect(Request $request)
    {
        $request->user()->disconnectTelegram();

        return redirect()->to(route('profile.edit').'#telegram')->with('success', __('Telegram sudah diputus.'));
    }

    // Kirim laporan bulan yang sedang dibuka di dashboard
    public function sendReport(Request $request, TelegramNotifier $notifier)
    {
        $validated = $request->validate([
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer|between:2000,2100',
        ]);

        $sent = $notifier->sendMonth($request->user(), CarbonImmutable::create((int) $validated['year'], (int) $validated['month']));

        return $sent
            ? back()->with('success', __('Laporan sudah dikirim ke Telegram!'))
            : back()->with('error', __('Gagal mengirim ke Telegram. Cek koneksinya di halaman Profil.'));
    }

    // Pesan masuk dari Telegram
    public function webhook(Request $request, TelegramUpdateHandler $handler)
    {
        $secret = (string) config('services.telegram.webhook_secret');

        abort_unless($secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        $handler->handle($request->all());

        return response()->noContent();
    }
}
