<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;

class TelegramWebhook extends Command
{
    protected $signature = 'telegram:webhook {--delete : Hapus webhook supaya telegram:listen bisa dipakai}';

    protected $description = 'Daftarkan alamat web ini ke bot Telegram';

    public function handle(TelegramClient $client): int
    {
        if ($this->option('delete')) {
            $response = $client->call('deleteWebhook');
        } else {
            $url = route('telegram.webhook');

            if (! str_starts_with($url, 'https://') || blank(config('services.telegram.webhook_secret'))) {
                $this->error('Butuh APP_URL berawalan https:// dan TELEGRAM_WEBHOOK_SECRET.');

                return self::FAILURE;
            }

            $response = $client->call('setWebhook', [
                'url' => $url,
                'secret_token' => config('services.telegram.webhook_secret'),
                'allowed_updates' => ['message'],
            ]);
        }

        if (! $response?->successful()) {
            $this->error('Gagal: '.($response?->json('description') ?? 'tidak tersambung'));

            return self::FAILURE;
        }

        $this->info('Berhasil.');

        return self::SUCCESS;
    }
}
