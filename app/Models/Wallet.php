<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'opening_balance',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
    ];

    // Dompet dimiliki oleh seorang User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Satu dompet bisa memiliki banyak transaksi
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Transaksi transfer masuk ke dompet ini
    public function transferInTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'target_wallet_id')->where('type', 'transfer');
    }

    // Memuat total yang dibutuhkan balance()
    public function scopeWithTotals($query)
    {
        return $query
            ->withSum(['transactions as total_income' => fn ($q) => $q->where('type', 'income')->untilToday()], 'amount')
            ->withSum(['transactions as total_expense' => fn ($q) => $q->where('type', 'expense')->untilToday()], 'amount')
            ->withSum(['transactions as total_transfer_out' => fn ($q) => $q->where('type', 'transfer')->untilToday()], 'amount')
            ->withSum(['transferInTransactions as total_transfer_in' => fn ($q) => $q->untilToday()], 'amount');
    }

    // Saldo awal ditambah transaksi sampai hari ini. Dompetnya harus diambil dengan withTotals().
    public function balance(): float
    {
        return round($this->opening_balance + $this->total_income + $this->total_transfer_in
            - $this->total_expense - $this->total_transfer_out, 2);
    }
}
