<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Import transaksi dari CSV dengan format kolom yang sama seperti hasil ekspor:
 * Tanggal, Judul, Tipe, Dompet, Kategori, Jumlah, Catatan.
 *
 * Semua baris divalidasi dulu. Kalau ada satu saja yang salah, tidak ada yang disimpan.
 */
class TransactionCsvImporter
{
    // Batas kolom decimal(15, 2)
    public const MAX_AMOUNT = '9999999999999.99';

    public const MAX_DESCRIPTION = 5000;

    private array $wallets = [];

    private array $categories = [];

    public function __construct(private User $user) {}

    /**
     * @return array{count: int, errors: list<string>, wallet_ids: list<int>}
     */
    public function import(string $path): array
    {
        [$rows, $errors] = $this->parse($path);

        if ($errors || ! $rows) {
            return ['count' => 0, 'errors' => $errors, 'wallet_ids' => []];
        }

        $walletIds = DB::transaction(function () use ($rows) {
            $used = [];
            $this->wallets = $this->user->wallets()->pluck('id', 'name')->all();
            $this->categories = $this->user->categories()->pluck('id', 'name')->all();

            foreach ($rows as $row) {
                $transaction = $this->user->transactions()->create([
                    'wallet_id'        => $this->walletId($row['wallet']),
                    'target_wallet_id' => $this->walletId($row['target_wallet']),
                    'category_id'      => $this->categoryId($row['category'], $row['type']),
                    'type'             => $row['type'],
                    'title'            => $row['title'],
                    'amount'           => $row['amount'],
                    'date'             => $row['date'],
                    'description'      => $row['description'],
                ]);
                array_push($used, $transaction->wallet_id, $transaction->target_wallet_id);
            }

            return array_values(array_unique(array_filter($used)));
        });

        return ['count' => count($rows), 'errors' => [], 'wallet_ids' => $walletIds];
    }

    private function parse(string $path): array
    {
        $rows = [];
        $errors = [];
        $handle = fopen($path, 'r');

        // Excel dengan regional Indonesia memakai titik koma sebagai pemisah
        $header = (string) fgets($handle);
        $delimiter = substr_count($header, ';') > substr_count($header, ',') ? ';' : ',';

        $line = 1;
        while (($cells = fgetcsv($handle, null, $delimiter, '"', '\\')) !== false) {
            $line++;
            $cells = array_map(fn ($cell) => trim((string) $cell), $cells);

            if (implode('', $cells) === '') {
                continue;
            }
            if (count($cells) < 6) {
                $errors[] = __('Baris :line: jumlah kolom kurang', ['line' => $line]);

                continue;
            }

            [$date, $title, $type, $wallet, $category, $amount] = $cells;

            $parsedDate = $date === '' ? date('Y-m-d') : self::parseDate($date);
            $parsedAmount = self::parseAmount($amount);

            if ($parsedDate === null) {
                $errors[] = __('Baris :line: tanggal tidak valid (pakai 2026-12-31 atau 31/12/2026)', ['line' => $line]);
            }
            if ($parsedAmount === null) {
                $errors[] = __('Baris :line: jumlah tidak valid', ['line' => $line]);
            }
            if (max(mb_strlen($title), mb_strlen($wallet), mb_strlen($category)) > 255) {
                $errors[] = __('Baris :line: teks terlalu panjang (maksimal 255 karakter)', ['line' => $line]);
            }

            if (mb_strlen($cells[6] ?? '') > self::MAX_DESCRIPTION) {
                $errors[] = __('Baris :line: catatan terlalu panjang (maksimal 5000 karakter)', ['line' => $line]);
            }

            $type = match (strtolower($type)) {
                'pemasukan', 'income' => 'income',
                'transfer' => 'transfer',
                default => 'expense',
            };

            $target = '';
            if ($type === 'transfer') {
                [$wallet, $target] = array_pad(preg_split('/\s*(?:->|➔)\s*/u', $wallet, 2) ?: [], 2, '');
            }

            $rows[] = [
                'date'          => $parsedDate,
                'title'         => $title !== '' ? $title : 'Transaksi Tanpa Judul',
                'type'          => $type,
                'wallet'        => $wallet,
                'target_wallet' => $target,
                'category'      => $type === 'transfer' ? '' : $category,
                'amount'        => $parsedAmount,
                'description'   => ($cells[6] ?? '') !== '' ? $cells[6] : null,
            ];
        }
        fclose($handle);

        return [$rows, $errors];
    }

    // Menerima 2026-12-31, 2026/12/31, 31/12/2026, dan 31-12-2026
    public static function parseDate(string $value): ?string
    {
        if (preg_match('#^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$#', $value, $m)) {
            [, $year, $month, $day] = $m;
        } elseif (preg_match('#^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$#', $value, $m)) {
            [, $day, $month, $year] = $m;
        } else {
            return null;
        }

        return checkdate((int) $month, (int) $day, (int) $year)
            ? sprintf('%04d-%02d-%02d', $year, $month, $day)
            : null;
    }

    // Menerima 50000.00 (hasil ekspor), 50.000, Rp 1.500.000, 1.500.000,50, dan 1,500,000.50
    public static function parseAmount(string $value): ?float
    {
        // Buang "Rp"/"Rp." di depan supaya titiknya tidak dianggap pemisah angka
        $number = preg_replace('/^\s*-?\s*rp\.?/i', '', $value);
        $number = trim(preg_replace('/[^0-9.,]/', '', $number), '.,');

        if ($number === '') {
            return null;
        }

        $lastDot = strrpos($number, '.');
        $lastComma = strrpos($number, ',');
        $decimal = null;

        if ($lastDot !== false && $lastComma !== false) {
            // Ada dua jenis pemisah: yang paling belakang adalah desimal
            $decimal = $lastDot > $lastComma ? '.' : ',';
        } elseif ($lastDot !== false || $lastComma !== false) {
            // Satu jenis pemisah: desimal hanya jika muncul sekali dan tidak diikuti tepat 3 digit
            $separator = $lastDot !== false ? '.' : ',';
            $digitsAfter = strlen($number) - strrpos($number, $separator) - 1;
            if (substr_count($number, $separator) === 1 && $digitsAfter !== 3) {
                $decimal = $separator;
            }
        }

        if ($decimal !== null) {
            $position = strrpos($number, $decimal);
            $whole = str_replace(['.', ','], '', substr($number, 0, $position));
            $number = $whole.'.'.substr($number, $position + 1);
        } else {
            $number = str_replace(['.', ','], '', $number);
        }

        $amount = round((float) $number, 2);

        return $amount <= (float) self::MAX_AMOUNT ? $amount : null;
    }

    private function walletId(string $name): ?int
    {
        // "Tanpa Dompet" adalah label kosong dari hasil ekspor, bukan nama dompet
        if ($name === '' || $name === '-' || $name === 'Tanpa Dompet') {
            return null;
        }

        return $this->wallets[$name] ??= $this->user->wallets()->create(['name' => $name])->id;
    }

    private function categoryId(string $name, string $type): ?int
    {
        if ($name === '' || $name === '-' || $name === 'Tanpa Kategori') {
            return null;
        }

        return $this->categories[$name] ??= $this->user->categories()->create([
            'name'  => $name,
            'type'  => $type,
            'color' => '#'.substr(md5($name), 0, 6),
        ])->id;
    }
}
