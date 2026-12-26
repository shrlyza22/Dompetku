<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Import transaksi dari CSV dengan format kolom yang sama seperti hasil ekspor:
 * Tanggal, Judul, Tipe, Dompet, Kategori, Jumlah, Catatan.
 *
 * Semua baris divalidasi dulu. Kalau ada satu saja yang salah, tidak ada yang disimpan.
 * Baris yang persis sama dengan transaksi yang sudah tercatat dilewati, supaya file yang diimpor dua kali tidak dobel.
 */
class TransactionCsvImporter
{
    // Batas kolom decimal(15, 2)
    public const MAX_AMOUNT = '9999999999999.99';

    public const MAX_DESCRIPTION = 5000;

    private const TYPES = [
        'pemasukan' => 'income', 'masuk' => 'income', 'income' => 'income',
        'pengeluaran' => 'expense', 'keluar' => 'expense', 'expense' => 'expense',
        'transfer' => 'transfer',
    ];

    private const NO_WALLET = 'Tanpa Dompet';

    // Kuncinya nama dalam huruf kecil, jadi "bca" dan "BCA" dompet yang sama
    private array $wallets = [];

    private array $categories = [];

    public function __construct(private User $user) {}

    /**
     * @return array{count: int, skipped: int, errors: list<string>, wallet_ids: list<int>}
     */
    public function import(string $path): array
    {
        [$rows, $errors] = $this->parse($path);

        if ($errors || ! $rows) {
            return ['count' => 0, 'skipped' => 0, 'errors' => $errors, 'wallet_ids' => []];
        }

        [$count, $walletIds] = DB::transaction(function () use ($rows) {
            $used = [];
            $count = 0;
            $this->wallets = $this->user->wallets()->latest('id')->pluck('id', 'name')
                ->mapWithKeys(fn ($id, $name) => [mb_strtolower($name) => $id])->all();
            $this->categories = $this->user->categories()->get()
                ->mapWithKeys(fn ($category) => [$category->type.':'.mb_strtolower($category->name) => $category->id])->all();
            $recorded = $this->recorded(array_column($rows, 'date'));

            foreach ($rows as $row) {
                // Dua kopi yang sama di hari yang sama tetap masuk dua-duanya, kecuali memang sudah tercatat dua
                $key = $this->rowKey($row);
                if (($recorded[$key] ?? 0) > 0) {
                    $recorded[$key]--;

                    continue;
                }

                $count++;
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

            return [$count, array_values(array_unique(array_filter($used)))];
        });

        return ['count' => $count, 'skipped' => count($rows) - $count, 'errors' => [], 'wallet_ids' => $walletIds];
    }

    private function parse(string $path): array
    {
        $rows = [];
        $errors = [];
        $handle = fopen($path, 'r');

        // Excel dengan regional Indonesia memakai titik koma sebagai pemisah
        $header = (string) fgets($handle);
        $hasBom = str_starts_with($header, "\u{FEFF}");
        $header = $hasBom ? substr($header, 3) : $header;
        $delimiter = substr_count($header, ';') > substr_count($header, ',') ? ';' : ',';

        $line = 1;
        // Baris pertama yang diawali tanggal berarti transaksi, bukan judul kolom
        if (self::parseDate(trim((string) str_getcsv($header, $delimiter, '"', '\\')[0])) !== null) {
            fseek($handle, $hasBom ? 3 : 0);
            $line = 0;
        }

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

            $type = self::TYPES[mb_strtolower($type)] ?? null;
            if ($type === null) {
                $errors[] = __('Baris :line: tipe tidak dikenal (pakai Pemasukan, Pengeluaran, atau Transfer)', ['line' => $line]);
            }
            // Pengeluaran sering ditulis minus. Untuk tipe lain, minus berarti ada yang keliru.
            if ($type !== null && $type !== 'expense' && $parsedAmount > 0 && preg_match('/^(rp\.?\s*)?[-−]/iu', $amount)) {
                $errors[] = __('Baris :line: jumlah minus hanya untuk pengeluaran', ['line' => $line]);
            }

            $target = '';
            if ($type === 'transfer') {
                [$wallet, $target] = array_pad(preg_split('/\s*(?:->|➔)\s*/u', $wallet, 2) ?: [], 2, '');

                if ($wallet === '' || $target === '') {
                    $errors[] = __('Baris :line: tulis dompet asal dan tujuan, misalnya BCA -> GoPay', ['line' => $line]);
                } elseif ($wallet !== self::NO_WALLET && mb_strtolower($wallet) === mb_strtolower($target)) {
                    $errors[] = __('Baris :line: dompet asal dan tujuan tidak boleh sama', ['line' => $line]);
                }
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

    // Jumlah transaksi yang sudah tercatat di tanggal-tanggal ini, per isi yang sama
    private function recorded(array $dates): array
    {
        return $this->user->transactions()
            ->whereDate('date', '>=', min($dates))
            ->whereDate('date', '<=', max($dates))
            ->get(['date', 'type', 'title', 'amount', 'wallet_id', 'target_wallet_id'])
            ->countBy(fn ($trx) => self::key($trx->date->toDateString(), $trx->type, $trx->title, (float) $trx->amount, $trx->wallet_id, $trx->target_wallet_id))
            ->all();
    }

    private function rowKey(array $row): string
    {
        // Dompet yang belum ada pasti belum punya transaksi
        $id = fn (string $name) => self::isNoWallet($name) ? null : ($this->wallets[mb_strtolower($name)] ?? 'baru');

        return self::key($row['date'], $row['type'], $row['title'], $row['amount'], $id($row['wallet']), $id($row['target_wallet']));
    }

    private static function key(string $date, string $type, string $title, float $amount, int|string|null $walletId, int|string|null $targetId): string
    {
        // Dompet tujuan hanya berlaku untuk transfer
        return json_encode([$date, $type, $title, number_format($amount, 2, '.', ''), $walletId, $type === 'transfer' ? $targetId : null]);
    }

    // "Tanpa Dompet" adalah label kosong dari hasil ekspor, bukan nama dompet
    private static function isNoWallet(string $name): bool
    {
        return in_array($name, ['', '-', self::NO_WALLET], true);
    }

    private function walletId(string $name): ?int
    {
        if (self::isNoWallet($name)) {
            return null;
        }

        return $this->wallets[mb_strtolower($name)] ??= $this->user->wallets()->create(['name' => $name])->id;
    }

    private function categoryId(string $name, string $type): ?int
    {
        if ($name === '' || $name === '-' || $name === 'Tanpa Kategori') {
            return null;
        }

        return $this->categories[$type.':'.mb_strtolower($name)] ??= $this->user->categories()->create([
            'name'  => $name,
            'type'  => $type,
            'color' => '#'.substr(md5($name), 0, 6),
        ])->id;
    }
}
