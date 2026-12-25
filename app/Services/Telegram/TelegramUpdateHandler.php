<?php

namespace App\Services\Telegram;

use App\Models\User;
use Illuminate\Support\Traits\Localizable;

/**
 * Menjawab pesan yang masuk ke bot, baik lewat webhook maupun telegram:listen.
 */
class TelegramUpdateHandler
{
    use Localizable;

    public function __construct(private TelegramClient $client, private TelegramNotifier $notifier) {}

    public function handle(array $update): void
    {
        $chat = $update['message']['chat'] ?? null;
        $text = $update['message']['text'] ?? null;

        // Laporan keuangan tidak boleh masuk ke grup
        if (! is_array($chat) || ! is_string($text) || ($chat['type'] ?? null) !== 'private') {
            return;
        }

        $chatId = (string) $chat['id'];
        [$command, $argument] = array_pad(preg_split('/\s+/', trim($text), 2), 2, '');

        if ($command === '/start' && $argument !== '') {
            $this->link($chatId, $argument, $update);

            return;
        }

        $user = User::where('telegram_chat_id', $chatId)->first();

        if (! $user) {
            $this->replyToStranger($chatId, $update, fn () => __('Hubungkan akunmu dulu dari halaman Profil di web Dompetku.'));

            return;
        }

        $this->notifier->localized($user, function () use ($user, $command, $chatId) {
            if (in_array($command, ['/laporan', '/report'], true)) {
                $this->notifier->sendMonth($user, TelegramNotifier::now());
            } elseif ($command === '/stop') {
                $user->disconnectTelegram();
                $this->client->sendMessage($chatId, __('Akunmu sudah diputus. Kamu tidak akan menerima notifikasi lagi.'));
            } else {
                $this->client->sendMessage($chatId, '/laporan '.__('untuk laporan bulan ini')."\n/stop ".__('untuk berhenti menerima notifikasi'));
            }
        });
    }

    private function link(string $chatId, string $token, array $update): void
    {
        $user = User::where('telegram_link_token', hash('sha256', $token))
            ->where('telegram_link_expires_at', '>', now())
            ->first();

        if (! $user) {
            $this->replyToStranger($chatId, $update, fn () => __('Tautan ini sudah tidak berlaku. Buat yang baru dari halaman Profil.'));

            return;
        }

        // Satu chat hanya untuk satu akun
        User::where('telegram_chat_id', $chatId)->whereKeyNot($user->id)->update(['telegram_chat_id' => null]);

        $user->forceFill([
            'telegram_chat_id' => $chatId,
            'telegram_link_token' => null,
            'telegram_link_expires_at' => null,
        ])->save();

        $this->notifier->localized($user, fn () => $this->client->sendMessage($chatId, '✅ '.__(
            'Terhubung ke akun Dompetku :name. Atur notifikasinya di halaman Profil.',
            ['name' => e($user->name)]
        )));
    }

    private function replyToStranger(string $chatId, array $update, callable $message): void
    {
        $locale = str_starts_with($update['message']['from']['language_code'] ?? '', 'id') ? 'id' : 'en';

        $this->withLocale($locale, fn () => $this->client->sendMessage($chatId, $message()));
    }
}
