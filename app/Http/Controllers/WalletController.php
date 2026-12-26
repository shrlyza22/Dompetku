<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\TransactionCsvImporter;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    private const OPENING_BALANCE_RULE = 'nullable|numeric|min:0|max:'.TransactionCsvImporter::MAX_AMOUNT;

    // Tampilkan daftar dompet
    public function index()
    {
        $wallets = auth()->user()->wallets()
            ->withCount('transactions')
            ->withTotals()
            ->get();

        // Uang yang tidak terikat dompet mana pun (misalnya karena dompetnya dihapus),
        // supaya total saldo di halaman ini tetap sama dengan dashboard
        $loose = auth()->user()->transactions()
            ->where(function ($query) {
                $query->whereNull('wallet_id')
                    ->orWhere(fn ($q) => $q->where('type', 'transfer')->whereNull('target_wallet_id'));
            })
            ->get(['type', 'amount', 'wallet_id', 'target_wallet_id']);

        $unassigned = [
            'count'   => $loose->count(),
            'balance' => $loose->sum(function ($trx) {
                if ($trx->type === 'transfer') {
                    return ($trx->target_wallet_id ? 0 : $trx->amount) - ($trx->wallet_id ? 0 : $trx->amount);
                }

                return $trx->type === 'income' ? $trx->amount : -$trx->amount;
            }),
        ];

        return view('wallets.index', compact('wallets', 'unassigned'));
    }

    // Simpan dompet baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'opening_balance' => self::OPENING_BALANCE_RULE,
        ]);
        $validated['opening_balance'] ??= 0;

        auth()->user()->wallets()->create($validated);

        return redirect()->route('wallets.index')
            ->with('success', __('Dompet berhasil dibuat!'));
    }

    // Ganti nama dan saldo awal dompet
    public function update(Request $request, Wallet $wallet)
    {
        $wallet = auth()->user()->wallets()->findOrFail($wallet->id);

        $validated = $request->validate([
            'wallet_name' => 'required|string|max:255',
            'wallet_opening_balance' => self::OPENING_BALANCE_RULE,
        ]);
        $wallet->update([
            'name' => $validated['wallet_name'],
            'opening_balance' => $request->has('wallet_opening_balance')
                ? $validated['wallet_opening_balance'] ?? 0
                : $wallet->opening_balance,
        ]);

        return redirect()->route('wallets.index')
            ->with('success', __('Dompet berhasil diubah!'));
    }

    // Hapus dompet
    public function destroy(Wallet $wallet)
    {
        // Pastikan dompet ini milik user yang sedang aktif
        $wallet = auth()->user()->wallets()->findOrFail($wallet->id);
        
        $wallet->delete();

        return redirect()->route('wallets.index')
            ->with('success', __('Dompet berhasil dihapus!'));
    }
}
