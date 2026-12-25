<?php

namespace App\Services\Telegram;

use App\Models\User;
use App\Services\TransactionCsvImporter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Mengubah satu baris chat seperti "kemarin bensin 50rb gopay" menjadi data transaksi.
 */
class ChatTransactionParser
{
    // Angka tanpa "rb" atau "Rp" di bawah ini kemungkinan besar maksudnya ribuan
    private const MIN_BARE_AMOUNT = 1000;

    private const DAYS = [
        ['minggu', 'sunday'], ['senin', 'monday'], ['selasa', 'tuesday'], ['rabu', 'wednesday'],
        ['kamis', 'thursday'], ['jumat', "jum'at", 'friday'], ['sabtu', 'saturday'],
    ];

    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'ags' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12,
    ];

    // Dipakai kalau judulnya belum pernah dicatat. Hanya berlaku jika user punya kategorinya.
    private const CATEGORY_WORDS = [
        'Makanan & Minuman' => 'makan|sarapan|kopi|nasi|mie|bakso|ayam|soto|sate|jajan|snack|minum|teh|roti|martabak|food|lunch|dinner|breakfast|coffee',
        'Transportasi' => 'bensin|ojek|ojol|grab|gojek|parkir|tol|bus|kereta|krl|mrt|taksi|taxi|angkot|fuel|parking|train',
        'Tagihan & Utilitas' => 'listrik|air|pdam|wifi|internet|pulsa|kuota|kos|kost|kontrakan|sewa|bpjs|token|electricity|rent',
        'Hiburan' => 'film|bioskop|netflix|spotify|game|konser|karaoke|movie|concert',
        'Belanja' => 'baju|sepatu|celana|skincare|sabun|supermarket|indomaret|alfamart|groceries|clothes',
        'Gaji' => 'gaji|gajian|salary',
        'Bonus' => 'bonus|thr|komisi|cashback',
    ];

    private const INCOME_START = '/^(gaji|gajian|bonus|thr|komisi|cashback|refund|salary|dapat|dapet|terima|nerima|dikasih|received|got)(?![\p{L}\d])/iu';

    private const ONLY_TRANSFER = '/^(transfer|tf|top ?up|pindah(kan|in)?|tarik|isi|withdraw|move)( (tunai|saldo|uang|duit|cash|money))*$/iu';

    private Collection $wallets;

    private Collection $categories;

    private CarbonImmutable $today;

    public function __construct(private User $user)
    {
        // Nama terpanjang dulu, supaya "BCA Syariah" tidak terbaca sebagai "BCA"
        $this->wallets = $user->wallets()->get()->sortByDesc(fn ($wallet) => mb_strlen($wallet->name))->values();
        $this->categories = $user->categories()->get();
        $this->today = CarbonImmutable::today();
    }

    /**
     * @return array{data?: array, error?: string}
     */
    public function parse(string $line): array
    {
        $text = Str::squish($line);
        $type = null;

        if (preg_match('/^([+-])\s*/u', $text, $m)) {
            $type = $m[1] === '+' ? 'income' : 'expense';
            $text = mb_substr($text, mb_strlen($m[0]));
        } elseif (preg_match('/^(pemasukan|income|pengeluaran|expense)(?![\p{L}\d])\s*:?\s*/iu', $text, $m)) {
            $type = in_array(mb_strtolower($m[1]), ['pemasukan', 'income'], true) ? 'income' : 'expense';
            $text = mb_substr($text, mb_strlen($m[0]));
        }

        $date = $this->takeDate($text);
        if (! $date) {
            return ['error' => __('tanggalnya tidak valid')];
        }
        if ($date->isAfter($this->today)) {
            return ['error' => __('tanggalnya belum lewat')];
        }

        $wallets = $this->takeWallets($text);

        [$amount, $sign, $error] = $this->takeAmount($text);
        if ($error) {
            return ['error' => $error];
        }
        $type ??= $sign;

        $title = $this->cleanTitle($text);
        if (count($wallets) > 1 || ($wallets && preg_match(self::ONLY_TRANSFER, $title))) {
            return ['error' => __('transfer antar dompet dicatat lewat web')];
        }

        $wallet = $wallets[0] ?? null;
        $title = $title !== '' ? $title : ($wallet?->name ?? '');
        if ($title === '') {
            return ['error' => __('tulis juga untuk apa, misalnya: kopi 20rb')];
        }
        if (mb_strlen($title) > 255) {
            return ['error' => __('tulisannya terlalu panjang')];
        }

        // Judul yang sama sebelumnya menentukan jenis dan kategorinya
        $previous = $this->user->transactions()
            ->whereRaw('lower(title) = ?', [mb_strtolower($title)])
            ->whereIn('type', $type ? [$type] : ['income', 'expense'])
            ->latest('date')->latest('id')->first();
        $type ??= $previous?->type ?? (preg_match(self::INCOME_START, $title) ? 'income' : 'expense');

        return ['data' => [
            'type' => $type,
            'title' => Str::ucfirst($title),
            'amount' => $amount,
            'date' => $date->toDateString(),
            // Kalau dompetnya cuma satu, tidak perlu ditulis
            'wallet_id' => $wallet?->id ?? ($this->wallets->count() === 1 ? $this->wallets->first()->id : null),
            'category_id' => $previous?->category_id ?? $this->guessCategory($title, $type),
        ]];
    }

    // Semua fungsi take* juga menghapus bagian yang sudah terbaca dari $text
    private function takeDate(string &$text): ?CarbonImmutable
    {
        $today = $this->today;
        $names = implode('|', array_keys(self::MONTHS));

        // 5/12, 5-12-2026. "1/2 kg" bukan tanggal.
        if ($m = $this->take('(\d{1,2})[\/-](\d{1,2})(?:[\/-](\d{4}|\d{2}))?(?!\s*(?:kg|ons|gram|gr|liter|lusin|porsi|jam|hari))', $text)) {
            return $this->dateFrom((int) $m[1], (int) $m[2], $m[3] ?? '');
        }
        // 5 des, 5 desember 2026
        if ($m = $this->take('(?:(?:tgl|tanggal)\.?\s*)?(\d{1,2})\s+('.$names.')(?:[a-z]{0,6})(?:\s+(\d{4}))?', $text)) {
            return $this->dateFrom((int) $m[1], self::MONTHS[mb_strtolower($m[2])], $m[3] ?? '');
        }
        // tgl 5: tanggal 5 terakhir yang sudah lewat
        if ($m = $this->take('(?:tgl|tanggal)\.?\s*(\d{1,2})', $text)) {
            $day = (int) $m[1];
            for ($i = 0; $i < 3 && $day >= 1 && $day <= 31; $i++) {
                $month = $today->startOfMonth()->subMonths($i);
                if ($day <= $month->daysInMonth && ! $month->setDay($day)->isAfter($today)) {
                    return $month->setDay($day);
                }
            }

            return null;
        }
        if ($m = $this->take('(\d{1,3})\s*(?:hari|days?)\s*(?:yang\s*|yg\s*)?(?:lalu|ago)', $text)) {
            return $today->subDays((int) $m[1]);
        }
        if ($this->take('kemar[ie]n\s+(?:lusa|dulu)|day before yesterday', $text)) {
            return $today->subDays(2);
        }
        if ($this->take('kemar[ie]n|kmrn|tadi malam|semalam|yesterday|last night', $text)) {
            return $today->subDay();
        }
        if ($this->take('minggu lalu|minggu kemar[ie]n|last week', $text)) {
            return $today->subWeek();
        }
        if ($this->take('hari ini|tadi pagi|tadi siang|tadi sore|barusan|tadi|today|just now', $text)) {
            return $today;
        }
        foreach (self::DAYS as $index => $words) {
            if ($m = $this->take('(?:hari\s+|last\s+)?(?:'.implode('|', $words).')(?!\s+(?:ini|depan))(\s+(?:lalu|kemar[ie]n))?', $text)) {
                $back = ($today->dayOfWeek - $index + 7) % 7;

                return $today->subDays($back === 0 && isset($m[1]) ? 7 : $back);
            }
        }

        return $today;
    }

    private function dateFrom(int $day, int $month, string $year): ?CarbonImmutable
    {
        if ($year !== '') {
            $year = (int) (strlen($year) === 2 ? '20'.$year : $year);

            return $year >= 1970 && checkdate($month, $day, $year) ? CarbonImmutable::create($year, $month, $day) : null;
        }

        // Tanpa tahun: yang terakhir sudah lewat. 29 Februari bisa sampai 8 tahun ke belakang.
        for ($year = $this->today->year; $year > $this->today->year - 9; $year--) {
            if (checkdate($month, $day, $year) && ! CarbonImmutable::create($year, $month, $day)->isAfter($this->today)) {
                return CarbonImmutable::create($year, $month, $day);
            }
        }

        return null;
    }

    private function takeWallets(string &$text): array
    {
        $found = [];
        foreach ($this->wallets as $wallet) {
            if (trim($wallet->name) !== '' && $this->take('(?:(?:pakai|pake|dari|via|lewat|ke|di|from|with|using|to)\s+)?'.preg_quote(Str::squish($wallet->name), '/'), $text)) {
                $found[] = $wallet;
            }
        }

        return $found;
    }

    /** @return array{?float, ?string, ?string} jumlah, jenis dari tanda + atau -, pesan error */
    private function takeAmount(string &$text): array
    {
        preg_match_all('/(?<![\p{L}\d.,])([+-])?\s?(rp\.?\s*)?(\d[\d.,]*)\s*(rb|rbu|ribu|k|jt|juta|miliar|milyar)?(?![\p{L}\d])/iu', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $all = collect($matches)->map(fn ($m) => [
            'match' => $m[0],
            'sign' => $m[1][0] ?? '',
            'marked' => ($m[2][0] ?? '') !== '' || ($m[4][0] ?? '') !== '',
            'value' => self::amount($m[3][0], mb_strtolower($m[4][0] ?? '')),
        ]);
        $marked = $all->where('marked', true);
        $chosen = $marked->isNotEmpty() ? $marked : $all->filter(fn ($a) => $a['value'] === null || $a['value'] >= self::MIN_BARE_AMOUNT);

        if ($chosen->count() > 1) {
            return [null, null, __('ada lebih dari satu jumlah. Tulis satu transaksi per baris')];
        }
        if ($chosen->isEmpty()) {
            return [null, null, $all->isEmpty()
                ? __('jumlah uangnya belum ada')
                : __('jumlahnya kurang jelas. Tulis :example', ['example' => $all->last()['value'].'rb / Rp '.$all->last()['value']])];
        }

        $amount = $chosen->first();
        if (! $amount['value'] || $amount['value'] > (float) TransactionCsvImporter::MAX_AMOUNT) {
            return [null, null, __('jumlahnya tidak valid')];
        }

        [$match, $position] = $amount['match'];
        $text = substr_replace($text, ' ', $position, strlen($match));

        return [$amount['value'], ['+' => 'income', '-' => 'expense'][$amount['sign']] ?? null, null];
    }

    private static function amount(string $number, string $unit): ?float
    {
        $number = rtrim($number, '.,');
        $multiplier = match ($unit) {
            'rb', 'rbu', 'ribu', 'k' => 1000,
            'jt', 'juta' => 1000000,
            'miliar', 'milyar' => 1000000000,
            default => 1,
        };

        // 1,5jt dan 1.250jt: pemisahnya desimal
        $value = $multiplier >= 1000000 && preg_match('/^\d+[.,]\d+$/', $number)
            ? (float) str_replace(',', '.', $number)
            : TransactionCsvImporter::parseAmount($number);

        return $value === null ? null : round($value * $multiplier, 2);
    }

    private function cleanTitle(string $text): string
    {
        $text = trim(Str::squish($text), " \t.,;:-+=");
        // Kata sambung yang tertinggal di ujung setelah dompet atau jumlahnya diambil
        $text = preg_replace('/\s+(pakai|pake|dari|via|lewat|sebesar|seharga|from|with|using|for)$/iu', '', $text);

        return trim($text, " .,;:-+=");
    }

    private function guessCategory(string $title, string $type): ?int
    {
        $categories = $this->categories->where('type', $type);

        // Nama kategorinya disebut di judul
        $named = $categories->sortByDesc(fn ($category) => mb_strlen($category->name))
            ->first(fn ($category) => preg_match('/(?<![\p{L}\d])'.preg_quote($category->name, '/').'(?![\p{L}\d])/iu', $title));
        if ($named) {
            return $named->id;
        }

        foreach (self::CATEGORY_WORDS as $name => $words) {
            if (preg_match('/(?<![\p{L}\d])('.$words.')(?![\p{L}\d])/iu', $title) && $category = $categories->firstWhere('name', $name)) {
                return $category->id;
            }
        }

        return null;
    }

    private function take(string $pattern, string &$text): ?array
    {
        $regex = '/(?<![\p{L}\d.,\/])(?:'.$pattern.')(?![\p{L}\d\/])/iu';
        if (! preg_match($regex, $text, $m, PREG_UNMATCHED_AS_NULL)) {
            return null;
        }
        $text = Str::squish(preg_replace($regex, ' ', $text, 1));

        return $m;
    }
}
