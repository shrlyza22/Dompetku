<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mencari dompet yang saldonya minus, supaya user bisa diberi tahu.
 */
class NegativeBalance
{
    /**
     * Dompet yang jadi minus, atau makin minus, kalau transaksi ini disimpan.
     *
     * @param  array<string, mixed>  $new
     * @return array{wallet: Wallet, balance: float, key: string}|null
     */
    public static function causedBy(User $user, array $new, ?Transaction $old = null): ?array
    {
        $before = $old ? self::effects($old->attributesToArray()) : [];
        $after = self::effects($new);
        $wallets = $user->wallets()->withTotals()->findMany(array_keys($before + $after));

        return self::firstNegative($wallets, $before, $after);
    }

    /**
     * Dompet yang jadi minus, atau makin minus, kalau transaksi ini dihapus.
     *
     * @param  Collection<int, Wallet>  $wallets  diambil dengan withTotals()
     * @return array{wallet: Wallet, balance: float, key: string}|null
     */
    public static function causedByDeleting(Transaction $transaction, Collection $wallets): ?array
    {
        return self::firstNegative($wallets, self::effects($transaction->attributesToArray()), []);
    }

    private static function firstNegative(Collection $wallets, array $before, array $after): ?array
    {
        foreach ($wallets as $wallet) {
            $change = round(($after[$wallet->id] ?? 0) - ($before[$wallet->id] ?? 0), 2);
            $balance = round($wallet->balance() + $change, 2);

            if ($change < 0 && $balance < 0) {
                return ['wallet' => $wallet, 'balance' => $balance, 'key' => $wallet->id.':'.number_format($balance, 2, '.', '')];
            }
        }

        return null;
    }

    /**
     * Catatan untuk transaksi yang sudah tersimpan, satu kalimat per dompet yang minus.
     *
     * @return list<string>
     */
    public static function notes(User $user, array $walletIds): array
    {
        return $user->wallets()->withTotals()->findMany($walletIds)
            ->filter(fn (Wallet $wallet) => $wallet->balance() < 0)
            ->map(fn (Wallet $wallet) => __('Saldo :wallet sekarang minus :amount.', [
                'wallet' => $wallet->name,
                'amount' => PeriodReport::rupiah(abs($wallet->balance())),
            ]))
            ->values()
            ->all();
    }

    // Perubahan saldo tiap dompet hari ini akibat satu transaksi
    private static function effects(array $transaction): array
    {
        if (Carbon::parse($transaction['date'])->setTimezone(config('app.timezone'))->isFuture()) {
            return [];
        }

        $amount = (float) $transaction['amount'];
        $from = $transaction['wallet_id'] ?? null;
        $to = $transaction['type'] === 'transfer' ? $transaction['target_wallet_id'] ?? null : null;

        return array_filter([
            $from => $transaction['type'] === 'income' ? $amount : -$amount,
            $to => $amount,
        ], fn ($walletId) => $walletId !== '', ARRAY_FILTER_USE_KEY);
    }
}
