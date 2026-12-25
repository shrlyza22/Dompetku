<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Ringkasan pemasukan dan pengeluaran user dalam satu periode. Transfer antar dompet tidak dihitung.
 */
class PeriodReport
{
    private const TOP_CATEGORIES = 3;

    /** @param Collection<int, array{name: string, total: float, color: string}> $expenseByCategory */
    private function __construct(
        public readonly float $income,
        public readonly float $expense,
        public readonly Collection $expenseByCategory,
    ) {}

    public static function for(User $user, CarbonInterface $start, CarbonInterface $end): self
    {
        $inPeriod = fn (string $type) => $user->transactions()
            ->where('type', $type)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString());

        return new self(
            (float) $inPeriod('income')->sum('amount'),
            (float) $inPeriod('expense')->sum('amount'),
            $inPeriod('expense')
                ->selectRaw('category_id, sum(amount) as total')
                ->groupBy('category_id')
                ->with('category')
                ->get()
                ->map(fn ($item) => [
                    'name'  => $item->category ? $item->category->name : __('Tanpa Kategori'),
                    'total' => (float) $item->total,
                    'color' => $item->category ? $item->category->color : '#6B7280',
                ]),
        );
    }

    // Pesan dalam format HTML Telegram
    public function toTelegram(string $period): string
    {
        $lines = [
            '📊 <b>'.e(__('Laporan Dompetku').', '.$period).'</b>',
            __('Pemasukan').': '.self::rupiah($this->income),
            __('Pengeluaran').': '.self::rupiah($this->expense),
            __('Sisa').': '.self::rupiah($this->income - $this->expense),
        ];

        $top = $this->expenseByCategory->sortByDesc('total')->take(self::TOP_CATEGORIES)->values();

        if ($top->isNotEmpty()) {
            array_push($lines, '', '<b>'.__('Paling boros').':</b>');

            foreach ($top as $i => $category) {
                $lines[] = ($i + 1).'. '.e($category['name']).': '.self::rupiah($category['total']);
            }
        }

        return implode("\n", $lines);
    }

    public static function rupiah(float $amount): string
    {
        return ($amount < 0 ? '-' : '').'Rp '.number_format(abs($amount), 0, ',', '.');
    }
}
