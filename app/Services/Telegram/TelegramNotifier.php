<?php

namespace App\Services\Telegram;

use App\Models\Transaction;
use App\Models\User;
use App\Services\PeriodReport;
use App\Services\TransactionPdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Traits\Localizable;

/**
 * Menyusun dan mengirim notifikasi sesuai pilihan tiap user.
 */
class TelegramNotifier
{
    use Localizable;

    public const EVENTS = ['budget', 'transaction', 'reminder', 'weekly', 'monthly'];

    public const DEFAULTS = ['events' => ['budget', 'monthly'], 'hour' => 19];

    // Persentase limit yang memicu peringatan, sama dengan halaman Dompet
    private const BUDGET_LEVELS = [100, 80];

    public function __construct(private TelegramClient $client) {}

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }

    // Laporan satu bulan: ringkasan plus PDF
    public function sendMonth(User $user, CarbonImmutable $month): bool
    {
        if (! $user->telegram_chat_id) {
            return false;
        }

        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        return $this->client->sendDocument(
            $user->telegram_chat_id,
            TransactionPdf::make($user, ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()])->output(),
            'laporan-dompetku-'.$start->format('Y-m').'.pdf',
            PeriodReport::for($user, $start, $end)->toTelegram($start->translatedFormat('F Y')),
        );
    }

    public function transactionCreated(User $user, Transaction $transaction): void
    {
        if (! $user->wantsTelegram('transaction')) {
            return;
        }

        $this->localized($user, fn () => $this->client->sendMessage($user->telegram_chat_id, implode("\n", [
            '📝 <b>'.__('Transaksi baru tercatat').'</b>',
            e($transaction->title).': '.PeriodReport::rupiah((float) $transaction->amount),
            __(['income' => 'Pemasukan', 'expense' => 'Pengeluaran'][$transaction->type] ?? 'Transfer').', '.$transaction->date->translatedFormat('d M Y'),
        ])));
    }

    // Peringatan limit bulan ini. Tiap tingkat hanya dikirim sekali per bulan dan per limit.
    public function checkBudget(User $user): void
    {
        $limit = $user->budgetLimit();

        if ($limit <= 0 || ! $user->wantsTelegram('budget')) {
            return;
        }

        $now = self::now();
        $spent = PeriodReport::for($user, $now->startOfMonth(), $now->endOfMonth())->expense;
        $percentage = $spent / $limit * 100;
        $level = collect(self::BUDGET_LEVELS)->first(fn ($level) => $percentage >= $level);

        $key = $now->format('Y-m').':'.$limit;
        $last = $user->telegram_sent['budget'] ?? null;

        if (! $level || (($last['key'] ?? null) === $key && $last['level'] >= $level)) {
            return;
        }

        $sent = $this->localized($user, fn () => $this->client->sendMessage($user->telegram_chat_id, implode("\n", [
            $level === 100
                ? '🚨 <b>'.__('Waduh, anggaran kamu sudah boncos!').'</b>'
                : '⚠️ <b>'.__('Hati-hati, sudah mendekati limit!').'</b>',
            __('Terpakai :spent dari :limit (:percent%)', [
                'spent' => PeriodReport::rupiah($spent),
                'limit' => PeriodReport::rupiah($limit),
                'percent' => floor($percentage),
            ]),
        ])));

        if ($sent) {
            $this->markSent($user, 'budget', ['key' => $key, 'level' => $level]);
        }
    }

    // Dipanggil tiap jam. Jika satu jadwal terlewat atau gagal, dicoba lagi di jam berikutnya pada hari yang sama.
    public function sendScheduled(User $user): void
    {
        $now = self::now();

        if ($now->hour < $user->telegramSettings()['hour']) {
            return;
        }

        $this->localized($user, function () use ($user, $now) {
            if ($now->day === 1) {
                $this->once($user, 'monthly', $now, fn () => $this->sendMonth($user, $now->subMonthNoOverflow()));
            }

            if ($now->isMonday()) {
                $this->once($user, 'weekly', $now, function () use ($user, $now) {
                    $start = $now->subWeek()->startOfWeek();
                    $end = $start->endOfWeek();

                    return $this->client->sendMessage($user->telegram_chat_id, PeriodReport::for($user, $start, $end)
                        ->toTelegram($start->translatedFormat('d M').' - '.$end->translatedFormat('d M Y')));
                });
            }

            if (! $user->transactions()->where('created_at', '>=', $now->startOfDay())->exists()) {
                $this->once($user, 'reminder', $now, fn () => $this->client->sendMessage(
                    $user->telegram_chat_id,
                    '✍️ '.__('Belum ada catatan hari ini. Ada pemasukan atau pengeluaran yang kelupaan?')
                        ."\n".__('Balas saja di sini, misalnya: kopi 20rb')
                ));
            }
        });
    }

    private function once(User $user, string $event, CarbonImmutable $now, callable $send): void
    {
        $today = $now->toDateString();

        // Chat bisa terputus di tengah jalan jika bot diblokir
        if (! $user->refresh()->wantsTelegram($event) || ($user->telegram_sent[$event] ?? null) === $today) {
            return;
        }

        if ($send()) {
            $this->markSent($user, $event, $today);
        }
    }

    private function markSent(User $user, string $event, mixed $value): void
    {
        $user->forceFill(['telegram_sent' => [...($user->telegram_sent ?? []), $event => $value]])->save();
    }

    public function localized(User $user, callable $callback): mixed
    {
        return $this->withLocale($user->telegramSettings()['locale'], $callback);
    }
}
