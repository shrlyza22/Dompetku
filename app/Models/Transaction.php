<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use SoftDeletes;

    // Nilai filter dompet untuk transaksi tanpa dompet
    public const NO_WALLET = 'none';

    protected $fillable = [
        'user_id',
        'wallet_id',
        'target_wallet_id',
        'category_id',
        'type',
        'title',
        'amount',
        'date',
        'description',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    // Tiap transaksi punya 1 pemilik
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Transaksi dicatat pada suatu dompet tertentu (optional)
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    // Dompet tujuan jika tipe transaksi adalah transfer
    public function targetWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'target_wallet_id');
    }

    // Transaksi dikategorikan ke dalam suatu kategori (optional)
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Data yang dibutuhkan modal edit di halaman daftar transaksi
    public function toModalData(): array
    {
        return [
            'id'               => $this->id,
            'wallet_id'        => $this->wallet_id,
            'target_wallet_id' => $this->target_wallet_id,
            'category_id'      => $this->category_id,
            'type'             => $this->type,
            'title'            => $this->title,
            'amount'           => $this->amount,
            'date'             => $this->date->format('Y-m-d'),
            'description'      => $this->description,
        ];
    }

    public function scopeWithoutWallet($query)
    {
        return $query->where(fn ($q) => $q->whereNull('wallet_id')
            ->orWhere(fn ($transfer) => $transfer->where('type', 'transfer')->whereNull('target_wallet_id')));
    }

    // Saldo hanya menghitung transaksi yang tanggalnya sudah tiba
    public function scopeUntilToday($query)
    {
        return $query->whereDate('date', '<=', today()->toDateString());
    }

    /**
     * Local scope untuk menyatukan logika filter pencarian & kategori/dompet/tanggal
     */
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? null, function ($q, $search) {
            $q->where(function ($sq) use ($search) {
                $sq->where('title', 'like', "%{$search}%")
                   ->orWhere('description', 'like', "%{$search}%");
            });
        })
        ->when($filters['type'] ?? null, fn($q, $type) => $q->where('type', $type))
        ->when($filters['wallet_id'] ?? null, function ($q, $walletId) {
            // Transaksi yang dompetnya kosong, sama dengan baris "Tanpa Dompet" di halaman Dompet
            if ($walletId === self::NO_WALLET) {
                $q->withoutWallet();

                return;
            }

            $q->where(function ($sq) use ($walletId) {
                $sq->where('wallet_id', $walletId)
                   // Hanya transfer yang punya dompet tujuan. Pengeluaran lama bisa terlanjur menyimpannya.
                   ->orWhere(fn ($transfer) => $transfer->where('type', 'transfer')->where('target_wallet_id', $walletId));
            });
        })
        ->when($filters['category_id'] ?? null, fn($q, $categoryId) => $q->where('category_id', $categoryId))
        ->when($filters['start_date'] ?? null, fn($q, $startDate) => $q->whereDate('date', '>=', $startDate))
        ->when($filters['end_date'] ?? null, fn($q, $endDate) => $q->whereDate('date', '<=', $endDate));
    }
}