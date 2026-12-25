<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    // Tampilkan daftar dompet
    public function index()
    {
        $wallets = auth()->user()->wallets()
            ->withCount('transactions')
            ->withSum(['transactions as total_income' => function ($query) {
                $query->where('type', 'income');
            }], 'amount')
            ->withSum(['transactions as total_expense' => function ($query) {
                $query->where('type', 'expense');
            }], 'amount')
            ->withSum(['transactions as total_transfer_out' => function ($query) {
                $query->where('type', 'transfer');
            }], 'amount')
            ->withSum(['transferInTransactions as total_transfer_in' => function ($query) {
                $query->where('type', 'transfer');
            }], 'amount')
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
        ]);

        auth()->user()->wallets()->create($validated);

        return redirect()->route('wallets.index')
            ->with('success', __('Dompet berhasil dibuat!'));
    }

    // Ganti nama dompet
    public function update(Request $request, Wallet $wallet)
    {
        $wallet = auth()->user()->wallets()->findOrFail($wallet->id);

        $validated = $request->validate(['wallet_name' => 'required|string|max:255']);
        $wallet->update(['name' => $validated['wallet_name']]);

        return redirect()->route('wallets.index')
            ->with('success', __('Nama dompet berhasil diubah!'));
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
