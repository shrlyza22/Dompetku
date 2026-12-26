<?php

namespace App\Services\Telegram;

use App\Models\Transaction;
use App\Models\User;
use App\Services\NegativeBalance;
use App\Services\PeriodReport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat dan membatalkan transaksi yang ditulis lewat chat.
 */
class ChatRecorder
{
    private const MAX_LINES = 20;

    public function __construct(private TelegramNotifier $notifier) {}

    // Satu baris satu transaksi. Kalau ada baris yang salah, tidak ada yang disimpan.
    public function record(User $user, string $text): string
    {
        $lines = collect(preg_split('/\R/u', $text))->map(fn ($line) => trim($line))->filter()->values();

        if ($lines->count() > self::MAX_LINES) {
            return __('Maksimal :max transaksi sekali kirim.', ['max' => self::MAX_LINES]);
        }

        $parser = new ChatTransactionParser($user);
        $results = $lines->map(fn ($line) => $parser->parse($line));
        $errors = $results->filter(fn ($result) => isset($result['error']));

        if ($errors->isNotEmpty()) {
            return '<b>'.__('Belum ada yang dicatat').'</b>'."\n".$errors
                ->map(fn ($result, $i) => '"'.e(mb_strimwidth($lines[$i], 0, 60, '…')).'": '.e($result['error']))
                ->implode("\n");
        }

        $transactions = DB::transaction(function () use ($user, $results) {
            $created = $results->map(fn ($result) => $user->transactions()->create($result['data']));
            $user->forceFill(['telegram_sent' => [...($user->telegram_sent ?? []), 'recorded' => $created->pluck('id')->all()]])->save();

            return $created;
        });

        return $this->summary($user, $transactions);
    }

    // Membatalkan pesan terakhir yang berhasil dicatat
    public function undo(User $user): string
    {
        $sent = $user->telegram_sent ?? [];
        $transactions = $user->transactions()->whereKey($sent['recorded'] ?? [])->get();

        if ($transactions->isEmpty()) {
            return __('Tidak ada catatan dari chat yang bisa dibatalkan.');
        }

        unset($sent['recorded']);
        DB::transaction(function () use ($user, $transactions, $sent) {
            $transactions->each->delete();
            $user->forceFill(['telegram_sent' => $sent])->save();
        });

        // Membatalkan pemasukan bisa membuat saldonya minus
        $receivedIn = $transactions->where('type', 'income')->pluck('wallet_id')->filter()->unique()->all();

        return implode("\n", [
            '<b>'.__('Dibatalkan').'</b>',
            ...$transactions->map(fn ($trx) => $this->line($trx)),
            ...array_map(fn ($note) => '⚠️ '.e($note), NegativeBalance::notes($user, $receivedIn)),
        ]);
    }

    private function summary(User $user, Collection $transactions): string
    {
        $transactions->each->load(['wallet', 'category']);

        $lines = ['✅ <b>'.__('Tercatat').'</b>'];
        foreach ($transactions as $trx) {
            $lines[] = $this->line($trx);
            $lines[] = e(implode(' · ', array_filter([
                $this->notifier::now()->isSameDay($trx->date) ? __('Hari ini') : $trx->date->translatedFormat('l, j M Y'),
                $trx->category?->name,
                $trx->wallet->name ?? __('Tanpa Dompet'),
            ])));
        }

        // Di chat tidak ada tombol konfirmasi, jadi diberi tahu setelah tercatat dan bisa dibatalkan
        $spentFrom = $transactions->where('type', 'expense')->pluck('wallet_id')->filter()->unique()->all();
        foreach (NegativeBalance::notes($user, $spentFrom) as $note) {
            $lines[] = '⚠️ '.e($note);
        }

        $lines[] = '';
        if ($transactions->contains('wallet_id', null) && $wallet = $user->wallets()->first()) {
            $lines[] = __('Supaya masuk ke dompet, tulis namanya juga, misalnya: :example', ['example' => 'kopi 20rb '.e($wallet->name)]);
        }
        $lines[] = __('Salah? Kirim /batal');

        return implode("\n", $lines);
    }

    private function line(Transaction $trx): string
    {
        return e($trx->title).': '.($trx->type === 'income' ? '+' : '-').PeriodReport::rupiah((float) $trx->amount);
    }
}
