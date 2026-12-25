<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Akun sementara berisi transaksi contoh. Tiap pengunjung mendapat akunnya sendiri.
 */
class DemoAccount
{
    private const LIFETIME_HOURS = 24;

    private const MONTHS = 4;

    public static function create(): User
    {
        self::deleteExpired();

        return DB::transaction(function () {
            $user = new User([
                'name' => 'Tamu Demo',
                'email' => 'demo-'.Str::lower(Str::random(20)).'@demo.invalid',
                'password' => Str::random(40),
                'monthly_budget_limit' => 4500000,
            ]);
            $user->forceFill([
                'has_password' => false,
                'email_verified_at' => now(),
                'demo_expires_at' => now()->addHours(self::LIFETIME_HOURS),
            ])->save();

            Category::seedDefaultsForUser($user->id);
            self::seedTransactions($user);

            return $user;
        });
    }

    // Dompet, kategori, dan transaksinya ikut terhapus lewat foreign key
    public static function deleteExpired(): int
    {
        return User::where('demo_expires_at', '<=', now())->delete();
    }

    private static function seedTransactions(User $user): void
    {
        $categories = $user->categories()->pluck('id', 'name');
        $categories['Kopi'] = $user->categories()->create(['name' => 'Kopi', 'type' => 'expense', 'color' => '#8B452C'])->id;
        $wallets = collect(['BCA', 'GoPay', 'Tunai'])->mapWithKeys(fn ($name) => [$name => $user->wallets()->create(['name' => $name])->id]);

        $today = CarbonImmutable::today();
        $rows = [];

        for ($date = $today->subMonthsNoOverflow(self::MONTHS - 1)->startOfMonth(); $date <= $today; $date = $date->addDay()) {
            foreach (self::day($date) as [$type, $title, $amount, $wallet, $category, $note]) {
                $rows[] = [
                    'user_id' => $user->id,
                    'type' => $type,
                    'title' => $title,
                    'amount' => $amount,
                    'date' => $date->toDateString(),
                    'wallet_id' => $wallets[$wallet],
                    // Untuk transfer, kolom kategori di self::day() berisi dompet tujuan
                    'target_wallet_id' => $type === 'transfer' ? $wallets[$category] : null,
                    'category_id' => $type === 'transfer' ? null : $categories[$category],
                    'description' => $note,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Transaction::insert($chunk);
        }
    }

    /** @return list<array{string, string, int, string, string, ?string}> */
    private static function day(CarbonImmutable $date): array
    {
        $day = $date->day;
        // Angka tetap per tanggal, supaya data terlihat bervariasi tapi selalu sama
        $vary = fn (int $max) => crc32($date->format('Y-m-d')) % ($max + 1);

        $rows = match ($day) {
            1 => [['income', 'Gaji bulanan', 6500000, 'BCA', 'Gaji', null]],
            2 => [['expense', 'Bayar kos', 1500000, 'BCA', 'Tagihan & Utilitas', 'Sudah termasuk air']],
            3 => [['transfer', 'Top up GoPay', 700000, 'BCA', 'GoPay', null]],
            4 => [['transfer', 'Tarik tunai', 500000, 'BCA', 'Tunai', null]],
            10 => [['expense', 'Token listrik', 200000 + 10000 * $vary(8), 'BCA', 'Tagihan & Utilitas', null]],
            12 => [['expense', 'Langganan film', 54000, 'BCA', 'Hiburan', null]],
            15 => [['expense', 'Internet rumah', 320000, 'BCA', 'Tagihan & Utilitas', null]],
            20 => [['income', 'Proyek freelance', 600000 + 50000 * $vary(10), 'BCA', 'Bonus', 'Desain poster acara kampus']],
            default => [],
        };

        $meals = ['Nasi padang', 'Ayam geprek', 'Mie ayam', 'Gado-gado', 'Soto ayam', 'Nasi goreng'];
        $rows[] = ['expense', $meals[$vary(5)], 18000 + 1000 * $vary(12), $day % 2 ? 'GoPay' : 'Tunai', 'Makanan & Minuman', null];

        if ($date->isWeekday() && $day % 2) {
            $rows[] = ['expense', 'Ojek online', 12000 + 1000 * $vary(6), 'GoPay', 'Transportasi', null];
        }
        if ($day % 3 === 0) {
            $rows[] = ['expense', 'Es kopi susu', 18000 + 1000 * $vary(7), 'BCA', 'Kopi', null];
        }
        if ($date->isSaturday()) {
            $rows[] = ['expense', 'Belanja mingguan', 130000 + 5000 * $vary(14), 'BCA', 'Belanja', null];
        }

        return $rows;
    }
}
