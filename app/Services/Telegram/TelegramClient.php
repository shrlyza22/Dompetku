<?php

namespace App\Services\Telegram;

use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramClient
{
    public static function configured(): bool
    {
        return filled(config('services.telegram.token')) && filled(config('services.telegram.username'));
    }

    public function sendMessage(string $chatId, string $html): bool
    {
        return $this->deliver($chatId, 'sendMessage', [
            'chat_id' => $chatId,
            'text' => $html,
            'parse_mode' => 'HTML',
        ]);
    }

    public function sendDocument(string $chatId, string $contents, string $filename, string $caption): bool
    {
        return $this->deliver($chatId, 'sendDocument', [
            'chat_id' => $chatId,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], fn (PendingRequest $http) => $http->attach('document', $contents, $filename));
    }

    /** Memanggil API Telegram. Null jika gagal tersambung. */
    public function call(string $method, array $data = [], ?callable $prepare = null, int $timeout = 20): ?Response
    {
        $http = Http::timeout($timeout)->connectTimeout(10)
            ->withOptions(array_filter(['verify' => config('services.ca_bundle')]));

        try {
            $response = ($prepare ? $prepare($http) : $http)
                ->post('https://api.telegram.org/bot'.config('services.telegram.token').'/'.$method, $data);
        } catch (\Throwable $e) {
            // Pesan error berisi URL lengkap dengan token, jadi jangan dicatat mentah-mentah
            Log::warning("Telegram $method gagal tersambung: ".str_replace((string) config('services.telegram.token'), '***', $e->getMessage()));

            return null;
        }

        if ($response->failed()) {
            Log::warning("Telegram $method ditolak: ".$response->status().' '.$response->json('description'));
        }

        return $response;
    }

    private function deliver(string $chatId, string $method, array $data, ?callable $prepare = null): bool
    {
        $response = $this->call($method, $data, $prepare);

        // Bot diblokir user, jadi berhenti mengirim ke sana
        if ($response?->status() === 403) {
            User::where('telegram_chat_id', $chatId)->update(['telegram_chat_id' => null]);
        }

        return $response?->successful() ?? false;
    }
}
