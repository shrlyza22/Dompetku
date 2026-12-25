<?php

namespace App\Services;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class TransactionPdf
{
    private const TOP_CATEGORIES = 6;

    /** @param array<string, mixed> $filters */
    public static function make(User $user, array $filters): \Barryvdh\DomPDF\PDF
    {
        $transactions = $user->transactions()
            ->with(['wallet', 'targetWallet', 'category'])
            ->filter($filters)
            ->latest('date')
            ->latest('id')
            ->get();

        $totalIncome = (float) $transactions->where('type', 'income')->sum('amount');
        $totalExpense = (float) $transactions->where('type', 'expense')->sum('amount');

        return Pdf::loadView('transactions.pdf', [
            'user' => $user,
            'days' => $transactions->groupBy(fn ($trx) => $trx->date->toDateString()),
            'count' => $transactions->count(),
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => $totalIncome - $totalExpense,
            'categories' => self::categories($transactions->where('type', 'expense'), $totalExpense),
            'period' => self::period($filters, $transactions),
            'printedAt' => CarbonImmutable::now(),
        ])->setPaper('a4');
    }

    // Pengeluaran per kategori, terbesar dulu. Sisanya digabung supaya tetap muat satu halaman.
    private static function categories(Collection $expenses, float $total): Collection
    {
        if ($total <= 0) {
            return collect();
        }

        $all = $expenses->groupBy('category_id')->map(fn ($group) => [
            'name' => $group->first()->category->name ?? __('Tanpa Kategori'),
            'color' => $group->first()->category->color ?? '#A8A29E',
            'total' => (float) $group->sum('amount'),
        ])->sortByDesc('total')->values();

        if ($all->count() > self::TOP_CATEGORIES) {
            $rest = $all->splice(self::TOP_CATEGORIES - 1);
            $all->push(['name' => __('Lainnya'), 'color' => '#A8A29E', 'total' => $rest->sum('total')]);
        }

        return $all->map(fn ($category) => [...$category, 'percent' => $category['total'] / $total * 100]);
    }

    // Dari tanggal yang difilter, atau dari transaksi pertama sampai terakhir
    private static function period(array $filters, Collection $transactions): ?string
    {
        $parse = fn ($value) => is_string($value) && $value !== ''
            ? rescue(fn () => CarbonImmutable::parse($value), null, false)
            : null;

        $start = $parse($filters['start_date'] ?? null) ?? $transactions->min('date');
        $end = $parse($filters['end_date'] ?? null) ?? $transactions->max('date');

        return $start && $end ? self::formatPeriod($start, $end) : null;
    }

    private static function formatPeriod(CarbonInterface $start, CarbonInterface $end): string
    {
        // Satu bulan penuh cukup ditulis nama bulannya
        if ($start->isSameMonth($end) && $start->day === 1 && $end->isLastOfMonth()) {
            return $start->translatedFormat('F Y');
        }

        return $start->isSameDay($end)
            ? $start->translatedFormat('d F Y')
            : $start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y');
    }
}
