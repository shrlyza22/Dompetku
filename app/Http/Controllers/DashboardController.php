<?php

namespace App\Http\Controllers;

use App\Services\PeriodReport;
use App\Services\Telegram\TelegramClient;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Nilai yang tidak masuk akal di URL diganti dengan bulan atau tahun ini
        $number = fn (string $key, int $min, int $max) => filter_var($request->query($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        $month = $number('month', 1, 12) ?: Carbon::now()->month;
        $year = $number('year', 2000, 2100) ?: Carbon::now()->year;
        $date = Carbon::createFromDate($year, $month, 1);

        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        // Ringkasan bulan terpilih
        $report = PeriodReport::for($user, $startOfMonth, $endOfMonth);
        $totalIncome = $report->income;
        $totalExpense = $report->expense;
        $expenseByCategory = $report->expenseByCategory;

        // Saldo bersih (seluruh waktu), termasuk saldo awal dompet, untuk mencerminkan total uang riil yang dimiliki
        $allTimeIncome = $user->transactions()->where('type', 'income')->sum('amount');
        $allTimeExpense = $user->transactions()->where('type', 'expense')->sum('amount');
        $netBalance = $user->wallets()->sum('opening_balance') + $allTimeIncome - $allTimeExpense;

        // Total pengeluaran dari hari ke hari. Hari yang belum lewat dibiarkan kosong.
        $isCurrentMonth = $startOfMonth->isSameMonth(now());
        $expenseByDay = $user->transactions()
            ->where('type', 'expense')
            ->whereDate('date', '>=', $startOfMonth->toDateString())
            ->whereDate('date', '<=', $endOfMonth->toDateString())
            ->selectRaw('date, sum(amount) as total')
            ->groupBy('date')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->date->day => (float) $row->total]);
        $lastDay = $isCurrentMonth ? max(now()->day, $expenseByDay->keys()->max() ?? 0) : $endOfMonth->day;
        $running = 0;
        $spendingByDay = [];
        foreach (range(1, $endOfMonth->day) as $day) {
            $running += $expenseByDay[$day] ?? 0;
            $spendingByDay[] = $day <= $lastDay ? $running : null;
        }

        // Sisa anggaran, dibagi rata untuk hari yang tersisa termasuk hari ini
        $budgetLimit = $user->budgetLimit();
        $budgetLeft = $budgetLimit - $totalExpense;
        $daysLeft = $isCurrentMonth ? $endOfMonth->day - now()->day + 1 : 0;
        $perDay = $daysLeft > 0 ? $budgetLeft / $daysLeft : 0;
        $perDay = floor($perDay >= 1000 ? $perDay / 1000 : $perDay) * ($perDay >= 1000 ? 1000 : 1);
        $monthName = $startOfMonth->translatedFormat($startOfMonth->isCurrentYear() ? 'F' : 'F Y');
        $rupiah = PeriodReport::rupiah(...);

        // Ekspresi maskot. Batas 80% dan 100% sama dengan peringatan di halaman Dompet
        $mood = match (true) {
            $netBalance < 0, $isCurrentMonth && $totalExpense >= $budgetLimit => 'boncos',
            $isCurrentMonth && $totalExpense >= $budgetLimit * 0.8 => 'cemas',
            $totalIncome == 0 && $totalExpense == 0 => 'tidur',
            default => 'senang',
        };

        // 5 Transaksi terbaru (Eager load category & wallet untuk cegah N+1)
        $recentTransactions = $user->transactions()
            ->with(['category', 'wallet', 'targetWallet'])
            ->latest('date')
            ->latest('id')
            ->take(5)
            ->get();

        $availableYears = range(Carbon::now()->year - 4, Carbon::now()->year + 1);
        $availableMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // Laporan bulan terpilih untuk dibagikan
        $telegramConfigured = TelegramClient::configured();
        $reportPdfUrl = route('transactions.export.pdf', [
            'start_date' => $startOfMonth->toDateString(),
            'end_date'   => $endOfMonth->toDateString(),
        ]);
        $reportPdfName = 'laporan-dompetku-' . $date->format('Y-m') . '.pdf';

        return view('dashboard', compact(
            'isCurrentMonth',
            'spendingByDay',
            'budgetLimit',
            'mood',
            'budgetLeft',
            'daysLeft',
            'perDay',
            'monthName',
            'rupiah',
            'telegramConfigured',
            'reportPdfUrl',
            'reportPdfName',
            'totalIncome', 
            'totalExpense', 
            'netBalance', 
            'recentTransactions', 
            'expenseByCategory', 
            'month', 
            'year', 
            'availableMonths', 
            'availableYears'
        ));
    }
}
