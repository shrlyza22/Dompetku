<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Console\Command;

class TelegramNotify extends Command
{
    protected $signature = 'telegram:notify';

    protected $description = 'Kirim laporan dan pengingat Telegram yang sudah waktunya';

    public function handle(TelegramNotifier $notifier): int
    {
        if (! TelegramClient::configured()) {
            return self::SUCCESS;
        }

        // Masalah pada satu user tidak menghentikan user lain
        User::whereNotNull('telegram_chat_id')
            ->eachById(fn (User $user) => rescue(fn () => $notifier->sendScheduled($user)));

        return self::SUCCESS;
    }
}
