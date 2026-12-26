<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\NegativeBalance;
use App\Services\PeriodReport;
use App\Services\Telegram\TelegramNotifier;
use App\Services\TransactionCsvImporter;
use App\Services\TransactionPdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    // Halaman daftar transaksi dengan pencarian & filter
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $transactions = auth()->user()->transactions()
            ->with(['wallet', 'targetWallet', 'category'])
            ->filter($filters)
            ->latest('date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Total per hari dihitung dari semua transaksi hari itu, karena satu hari bisa terpotong ke halaman berikutnya
        $dayTotals = [];
        if ($transactions->isNotEmpty()) {
            $rows = auth()->user()->transactions()
                ->filter($filters)
                ->whereDate('date', '>=', $transactions->last()->date->toDateString())
                ->whereDate('date', '<=', $transactions->first()->date->toDateString())
                ->selectRaw('date, type, sum(amount) as total')
                ->groupBy('date', 'type')
                ->get();
            foreach ($rows as $row) {
                $dayTotals[$row->date->toDateString()][$row->type] = (float) $row->total;
            }
        }
        $rupiah = PeriodReport::rupiah(...);

        $wallets = auth()->user()->wallets()->withTotals()->get();
        $categories = auth()->user()->categories;

        // Buka modal edit otomatis jika datang dari /transactions/{id}/edit
        $editTransaction = $request->filled('edit')
            ? auth()->user()->transactions()->find($request->integer('edit'))
            : null;

        return view('transactions.index', compact('transactions', 'dayTotals', 'rupiah', 'wallets', 'categories', 'editTransaction'));
    }

    // Form tambah berupa modal di halaman daftar
    public function create()
    {
        return redirect()->route('transactions.index', ['create' => 1]);
    }

    // Detail transaksi ditampilkan lewat modal edit
    public function show(Transaction $transaction)
    {
        return $this->edit($transaction);
    }

    // Simpan transaksi baru
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        if ($validated['type'] === 'transfer') {
            if (empty($validated['wallet_id']) || empty($validated['target_wallet_id'])) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['target_wallet_id' => __('Dompet asal dan dompet tujuan wajib diisi untuk transfer.')]);
            }
            if ($validated['wallet_id'] == $validated['target_wallet_id']) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['target_wallet_id' => __('Dompet tujuan tidak boleh sama dengan dompet asal.')]);
            }
            // Kategori dikosongkan untuk transfer agar tidak mengacaukan budget kategori pengeluaran
            $validated['category_id'] = null;
        } else {
            // Form tetap mengirim dompet tujuan walaupun kolomnya disembunyikan
            $validated['target_wallet_id'] = null;
        }

        if ($warning = $this->negativeBalanceWarning($request, $validated)) {
            return $warning;
        }

        // Otomatis nempel ke user yang lagi login
        $transaction = auth()->user()->transactions()->create($validated);
        $this->notifyTelegram($transaction);

        return redirect()->route('transactions.index')
            ->with('success', __('Transaksi berhasil ditambahkan!'))
            ->with('last_transaction_type', $validated['type']);
    }

    // Form edit berupa modal di halaman daftar
    public function edit(Transaction $transaction)
    {
        // Scope pencarian hanya pada transaksi milik user aktif untuk keamanan
        $transaction = auth()->user()->transactions()->findOrFail($transaction->id);

        return redirect()->route('transactions.index', ['edit' => $transaction->id]);
    }

    // Perbarui transaksi
    public function update(Request $request, Transaction $transaction)
    {
        $transaction = auth()->user()->transactions()->findOrFail($transaction->id);

        $validated = $request->validate($this->rules());

        if ($validated['type'] === 'transfer') {
            if (empty($validated['wallet_id']) || empty($validated['target_wallet_id'])) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['target_wallet_id' => __('Dompet asal dan dompet tujuan wajib diisi untuk transfer.')]);
            }
            if ($validated['wallet_id'] == $validated['target_wallet_id']) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['target_wallet_id' => __('Dompet tujuan tidak boleh sama dengan dompet asal.')]);
            }
            $validated['category_id'] = null;
        } else {
            // Form tetap mengirim dompet tujuan walaupun kolomnya disembunyikan
            $validated['target_wallet_id'] = null;
        }

        if ($warning = $this->negativeBalanceWarning($request, $validated, $transaction)) {
            return $warning;
        }

        $transaction->update($validated);
        $this->notifyTelegram();

        return redirect()->route('transactions.index')
            ->with('success', __('Transaksi berhasil diperbarui!'))
            ->with('last_transaction_type', $validated['type']);
    }

    // Hapus transaksi (Soft Delete)
    public function destroy(Transaction $transaction)
    {
        $transaction = auth()->user()->transactions()->findOrFail($transaction->id);
        $transaction->delete();

        return redirect()->route('transactions.index')
            ->with('success', __('Transaksi berhasil dihapus!'));
    }

    // Ekspor CSV
    public function exportCsv(Request $request)
    {
        $transactions = auth()->user()->transactions()
            ->with(['wallet', 'targetWallet', 'category'])
            ->filter($this->filters($request))
            ->latest('date')
            ->latest('id')
            ->get();

        $callback = function() use ($transactions) {
            $file = fopen('php://output', 'w');
            // Menulis header CSV
            fputcsv($file, ['Tanggal', 'Judul', 'Tipe', 'Dompet', 'Kategori', 'Jumlah (Rp)', 'Catatan']);

            foreach ($transactions as $trx) {
                $typeLabel = '';
                if ($trx->type === 'income') {
                    $typeLabel = 'Pemasukan';
                } elseif ($trx->type === 'expense') {
                    $typeLabel = 'Pengeluaran';
                } else {
                    $typeLabel = 'Transfer';
                }

                $walletLabel = '';
                if ($trx->type === 'transfer') {
                    $walletLabel = ($trx->wallet ? $trx->wallet->name : 'Tanpa Dompet') . ' -> ' . ($trx->targetWallet ? $trx->targetWallet->name : 'Tanpa Dompet');
                } else {
                    $walletLabel = $trx->wallet ? $trx->wallet->name : 'Tanpa Dompet';
                }

                fputcsv($file, [
                    $trx->date->format('Y-m-d'),
                    $trx->title,
                    $typeLabel,
                    $walletLabel,
                    $trx->category ? $trx->category->name : 'Tanpa Kategori',
                    $trx->amount,
                    $trx->description ?? ''
                ]);
            }
            fclose($file);
        };

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=laporan-transaksi-" . date('Ymd-His') . ".csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        return response()->stream($callback, 200, $headers);
    }

    // Ekspor PDF
    public function exportPdf(Request $request)
    {
        return TransactionPdf::make($request->user(), $this->filters($request))->download('laporan-transaksi-' . date('Ymd-His') . '.pdf');
    }

    // Import CSV
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $result = (new TransactionCsvImporter($request->user()))
            ->import($request->file('csv_file')->getRealPath());

        if ($result['errors']) {
            $shown = array_slice($result['errors'], 0, 3);
            $rest = count($result['errors']) - count($shown);

            return redirect()->route('transactions.index')->with('error',
                __('Import dibatalkan, tidak ada data yang disimpan.') . ' '
                . implode('. ', $shown)
                . '.' . ($rest > 0 ? ' ' . __('Dan :count masalah lainnya.', ['count' => $rest]) : ''));
        }

        if ($result['count'] === 0 && $result['skipped'] > 0) {
            return redirect()->route('transactions.index')
                ->with('success', __('Semua transaksi di file ini sudah tercatat, jadi tidak ada yang ditambahkan.'));
        }

        if ($result['count'] === 0) {
            return redirect()->route('transactions.index')->with('error', __('File CSV kosong atau tidak valid!'));
        }

        $this->notifyTelegram();

        return redirect()->route('transactions.index')
            ->with('success', implode(' ', [
                __(':count transaksi berhasil diimport!', ['count' => $result['count']]),
                ...($result['skipped'] ? [__(':count dilewati karena sudah tercatat.', ['count' => $result['skipped']])] : []),
                ...NegativeBalance::notes($request->user(), $result['wallet_ids']),
            ]))
            ->with('last_transaction_type', 'income');
    }

    // Saldo boleh minus, tapi user harus tahu dulu. Persetujuannya hanya berlaku untuk saldo yang ditampilkan,
    // jadi kalau jumlah atau dompetnya diganti lagi, peringatannya muncul lagi.
    private function negativeBalanceWarning(Request $request, array $new, ?Transaction $old = null): ?RedirectResponse
    {
        $negative = NegativeBalance::causedBy($request->user(), $new, $old);

        if (! $negative || $request->input('confirm_negative') === $negative['key']) {
            return null;
        }

        return redirect()->back()
            ->withInput(['confirm_negative' => $negative['key']] + $request->input())
            ->withErrors(['confirm_negative' => __('Saldo :wallet nggak cukup, nanti jadi minus :amount. Tetap simpan?', [
                'wallet' => $negative['wallet']->name,
                'amount' => PeriodReport::rupiah(abs($negative['balance'])),
            ])]);
    }

    private function rules(): array
    {
        return [
            'wallet_id'        => 'nullable|exists:wallets,id,user_id,' . auth()->id(),
            'target_wallet_id' => 'nullable|exists:wallets,id,user_id,' . auth()->id(),
            'category_id'      => 'nullable|exists:categories,id,user_id,' . auth()->id(),
            'type'             => 'required|in:income,expense,transfer',
            'title'            => 'required|string|max:255',
            'amount'           => 'required|numeric|min:0|max:' . TransactionCsvImporter::MAX_AMOUNT,
            'date'             => 'required|date|after_or_equal:1970-01-01|before:2100-01-01',
            'description'      => 'nullable|string|max:' . TransactionCsvImporter::MAX_DESCRIPTION,
        ];
    }

    // Filter dari URL. Nilai yang bentuknya salah dibuang, termasuk dari form dan link halaman.
    private function filters(Request $request): array
    {
        $filters = array_filter($request->query(), fn ($value, $key) => is_scalar($value)
            && (! in_array($key, ['start_date', 'end_date'], true) || Carbon::canBeCreatedFromFormat((string) $value, 'Y-m-d')), ARRAY_FILTER_USE_BOTH);

        $request->query->replace($filters);

        return $filters;
    }

    // Dikirim setelah halaman selesai dimuat, supaya user tidak menunggu Telegram
    private function notifyTelegram(?Transaction $created = null): void
    {
        $user = auth()->user();

        if (! $user->telegram_chat_id) {
            return;
        }

        defer(function () use ($user, $created) {
            $notifier = app(TelegramNotifier::class);

            if ($created) {
                $notifier->transactionCreated($user, $created);
            }
            $notifier->checkBudget($user);
        });
    }
}
