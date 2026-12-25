<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramUpdateHandler;
use Illuminate\Console\Command;

class TelegramListen extends Command
{
    protected $signature = 'telegram:listen';

    protected $description = 'Terima pesan bot di laptop (saat online pakai telegram:webhook)';

    public function handle(TelegramClient $client, TelegramUpdateHandler $handler): int
    {
        if (! TelegramClient::configured()) {
            $this->error('Isi TELEGRAM_BOT_TOKEN dan TELEGRAM_BOT_USERNAME di .env dulu.');

            return self::FAILURE;
        }

        $this->info('Menunggu pesan. Tekan Ctrl+C untuk berhenti.');
        $offset = 0;

        while (true) {
            $response = $client->call('getUpdates', ['offset' => $offset, 'timeout' => 25, 'allowed_updates' => ['message']], timeout: 35);

            // 401/404: token salah. 409: webhook masih aktif atau ada telegram:listen lain.
            if ($response && in_array($response->status(), [401, 404, 409], true)) {
                $this->error('Ditolak Telegram: '.$response->json('description'));

                return self::FAILURE;
            }

            if (! $response?->successful()) {
                sleep(5);

                continue;
            }

            foreach ($response->json('result', []) as $update) {
                $offset = $update['update_id'] + 1;
                rescue(fn () => $handler->handle($update));
                $this->line('Pesan diproses.');
            }
        }
    }
}
