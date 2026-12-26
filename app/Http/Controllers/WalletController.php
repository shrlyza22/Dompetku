<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\TransactionCsvImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletController extends Controller
{
    // Tampilkan daftar dompet
    public function index()
    {
        $wallets = auth()->user()->wallets()
            ->withCount(['transactions', 'transferInTransactions'])
            ->withTotals()
            ->get();

        // Uang yang tidak terikat dompet mana pun (misalnya karena dompetnya dihapus),
        // supaya total saldo di halaman ini tetap sama dengan dashboard
        $loose = auth()->user()->transactions()
            ->withoutWallet()
            ->get(['type', 'amount', 'date', 'wallet_id', 'target_wallet_id']);

        $unassigned = [
            'count'   => $loose->count(),
            'balance' => auth()->user()->unassigned_balance + $loose->reject(fn ($trx) => $trx->date->isFuture())->sum(function ($trx) {
                if ($trx->type === 'transfer') {
                    return ($trx->target_wallet_id ? 0 : $trx->amount) - ($trx->wallet_id ? 0 : $trx->amount);
                }

                return $trx->type === 'income' ? $trx->amount : -$trx->amount;
            }),
        ];

        // Perubahan saldo dompet lain kalau satu dompet dihapus beserta transfernya: [dompet yang dihapus][dompet lain]
        $transferEffects = [];
        $transfers = auth()->user()->transactions()
            ->where('type', 'transfer')
            ->whereNotNull('wallet_id')
            ->whereNotNull('target_wallet_id')
            ->untilToday()
            ->selectRaw('wallet_id, target_wallet_id, sum(amount) as total')
            ->groupBy('wallet_id', 'target_wallet_id')
            ->get();
        foreach ($transfers as $transfer) {
            [$from, $to, $total] = [$transfer->wallet_id, $transfer->target_wallet_id, (float) $transfer->total];
            $transferEffects[$from][$to] = ($transferEffects[$from][$to] ?? 0) - $total;
            $transferEffects[$to][$from] = ($transferEffects[$to][$from] ?? 0) + $total;
        }

        return view('wallets.index', compact('wallets', 'unassigned', 'transferEffects'));
    }

    // Simpan dompet baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'opening_balance' => 'nullable|numeric|min:0|max:'.TransactionCsvImporter::MAX_AMOUNT,
        ]);
        $validated['opening_balance'] ??= 0;

        auth()->user()->wallets()->create($validated);

        return redirect()->route('wallets.index')
            ->with('success', __('Dompet berhasil dibuat!'));
    }

    // Ganti nama dan saldo dompet
    public function update(Request $request, Wallet $wallet)
    {
        $wallet = auth()->user()->wallets()->withTotals()->findOrFail($wallet->id);

        // Yang diisi user adalah saldo sekarang. Kalau angkanya tidak diganti, saldonya dibiarkan,
        // supaya transaksi yang baru masuk (misalnya dari Telegram) tidak tertimpa dan dompet yang minus tetap bisa diganti namanya.
        $isChanged = $request->filled('wallet_balance')
            && $request->input('wallet_balance') !== $request->input('wallet_balance_before');

        $validated = $request->validate([
            'wallet_name' => 'required|string|max:255',
            'wallet_balance' => $isChanged ? 'numeric|min:0|max:'.TransactionCsvImporter::MAX_AMOUNT : 'nullable',
        ]);

        $changes = ['name' => $validated['wallet_name']];
        if ($isChanged) {
            // Selisihnya masuk ke saldo awal, jadi tidak tercatat sebagai pemasukan atau pengeluaran
            $opening = round($wallet->opening_balance + $validated['wallet_balance'] - $wallet->balance(), 2);

            if (abs($opening) > (float) TransactionCsvImporter::MAX_AMOUNT) {
                throw ValidationException::withMessages(['wallet_balance' => __('Jumlahnya terlalu besar.')]);
            }
            $changes['opening_balance'] = $opening;
        }
        $wallet->update($changes);

        return redirect()->route('wallets.index')
            ->with('success', __('Dompet berhasil diubah!'));
    }

    // Hapus dompet saja, atau beserta semua transaksinya
    public function destroy(Request $request, Wallet $wallet)
    {
        // Pastikan dompet ini milik user yang sedang aktif
        $wallet = auth()->user()->wallets()->findOrFail($wallet->id);

        $withTransactions = $request->input('transactions') === 'delete';

        DB::transaction(function () use ($wallet, $withTransactions) {
            if ($withTransactions) {
                $wallet->transactions()->delete();
                $wallet->transferInTransactions()->delete();
            }

            // Transaksinya tetap dihitung di "Tanpa Dompet", jadi saldo awalnya harus ikut ke sana.
            // Dompet yang belum pernah dipakai dihapus beserta saldonya.
            if ($wallet->transactions()->exists() || $wallet->transferInTransactions()->exists()) {
                auth()->user()->increment('unassigned_balance', $wallet->opening_balance);
            }
            $wallet->delete();
        });

        return redirect()->route('wallets.index')
            ->with('success', $withTransactions ? __('Dompet dan transaksinya berhasil dihapus!') : __('Dompet berhasil dihapus!'));
    }
}
