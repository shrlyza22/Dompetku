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

        // Saldo bersih (seluruh waktu) untuk mencerminkan total uang riil yang dimiliki
        $allTimeIncome = $user->transactions()->where('type', 'income')->sum('amount');
        $allTimeExpense = $user->transactions()->where('type', 'expense')->sum('amount');
        $netBalance = $allTimeIncome - $allTimeExpense;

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
