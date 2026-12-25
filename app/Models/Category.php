<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'type',
        'color',
    ];

    // Kategori dimiliki oleh seorang User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Satu kategori bisa digunakan di banyak transaksi
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Mengisi kategori bawaan/default untuk user baru
    public static function seedDefaultsForUser($userId)
    {
        $defaults = [
            // Pemasukan (income)
            ['name' => 'Gaji', 'type' => 'income', 'color' => '#647645'],
            ['name' => 'Investasi', 'type' => 'income', 'color' => '#4F7C82'],
            ['name' => 'Bonus', 'type' => 'income', 'color' => '#D19A3F'],
            ['name' => 'Lain-lain (Masuk)', 'type' => 'income', 'color' => '#8A7F76'],

            // Pengeluaran (expense)
            ['name' => 'Makanan & Minuman', 'type' => 'expense', 'color' => '#CC6B45'],
            ['name' => 'Transportasi', 'type' => 'expense', 'color' => '#4F7C82'],
            ['name' => 'Belanja', 'type' => 'expense', 'color' => '#C85B6D'],
            ['name' => 'Tagihan & Utilitas', 'type' => 'expense', 'color' => '#D19A3F'],
            ['name' => 'Hiburan', 'type' => 'expense', 'color' => '#7F9457'],
        ];

        foreach ($defaults as $cat) {
            self::create([
                'user_id' => $userId,
                'name'    => $cat['name'],
                'type'    => $cat['type'],
                'color'   => $cat['color']
            ]);
        }
    }
}
