<x-app-layout>
    <x-slot name="title">{{ __('Dompet') }}</x-slot>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-stone-900 dark:text-white">{{ __('Dompet') }}</h1>
    </x-slot>

    <div class="py-8">
        <div class="page">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <div class="md:col-span-1">
                    <div class="panel p-6">
                        <h3 class="text-md font-bold text-stone-800 dark:text-stone-200 mb-4">{{ __('Tambah Dompet Baru') }}</h3>

                        <form method="POST" action="{{ route('wallets.store') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label for="name" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">{{ __('Nama Dompet') }}</label>
                                <input type="text" name="name" id="name" required value="{{ old('name') }}" placeholder="{{ __('misal: Tunai / BCA / GoPay') }}"
                                       class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 text-sm">
                                @error('name') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="opening_balance" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">{{ __('Saldo Awal (Rp)') }}</label>
                                <input type="number" name="opening_balance" id="opening_balance" min="0" step="any" inputmode="decimal" value="{{ old('opening_balance') }}" placeholder="0" aria-describedby="opening_balance_hint"
                                       class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 text-sm">
                                <p id="opening_balance_hint" class="mt-1 text-xs text-stone-500 dark:text-stone-400">{{ __('Uang yang sudah ada di dompet ini sekarang. Tidak dihitung sebagai pemasukan.') }}</p>
                                @error('opening_balance') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                            </div>

                            <button type="submit"
                                    class="w-full rounded-full bg-clay-600 px-4 py-2 text-sm font-bold text-white hover:bg-clay-700 transition-all duration-300">
                                {{ __('+ Simpan Dompet') }}
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Limit anggaran dan daftar dompet (2 kolom) -->
                <div class="md:col-span-2 space-y-6">
                    <!-- Limit Anggaran Bulanan Card -->
                    <div class="panel p-6">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-md font-bold text-stone-800 dark:text-stone-200 flex items-center gap-1.5">
                                {{ __('Limit Anggaran') }}
                            </h3>
                            <button onclick="editBudgetLimit()" class="text-xs font-bold text-clay-600 dark:text-clay-400 hover:underline">
                                {{ __('Edit') }}
                            </button>
                        </div>
                        <div class="grid gap-x-8 gap-y-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                            <div class="space-y-3">
                            <div>
                                <span class="text-xs text-stone-500 dark:text-stone-400">{{ __('Total Belanja Bulan Ini:') }}</span>
                                <p class="text-lg font-extrabold text-stone-900 dark:text-white" id="budget-spent-text">
                                    Rp {{ number_format(auth()->user()->transactions()->where('type', 'expense')->whereMonth('date', now()->month)->whereYear('date', now()->year)->sum('amount'), 0, ',', '.') }}
                                </p>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs font-semibold text-stone-500 dark:text-stone-400 mb-1">
                                    <span id="budget-percentage">0% {{ __('terpakai') }}</span>
                                    <span id="budget-limit-text">{{ __('Limit') }}: Rp 5.000.000</span>
                                </div>
                                <div class="w-full bg-stone-200 dark:bg-stone-800 rounded-full h-2 overflow-hidden">
                                    <div id="budget-progress-bar" class="bg-blush-500 h-full rounded-full transition-all duration-500" style="width: 0%"></div>
                                </div>
                            </div>
                            </div>
                            <div class="flex items-center gap-3 lg:max-w-xs">
                                {{-- updateBudgetUI() menampilkan satu ekspresi sesuai pemakaian anggaran --}}
                                @foreach (['senang', 'cemas', 'boncos'] as $mood)
                                    <x-maskot :mood="$mood" :data-mood="$mood" class="w-20 h-auto shrink-0 hidden" />
                                @endforeach
                                <p id="budget-status-message"></p>
                            </div>
                        </div>
                    </div>

                    <div class="panel p-6">
                        <h3 class="text-md font-bold text-stone-800 dark:text-stone-200 mb-4">{{ __('Daftar Dompet Kamu') }}</h3>

                        @if ($wallets->isEmpty() && $unassigned['count'] === 0 && $unassigned['balance'] == 0)
                            <div class="text-center py-8 text-stone-600 dark:text-stone-400">
                                <x-maskot mood="tidur" class="w-36 h-auto mx-auto mb-3" />
                                <p class="text-sm">{{ __('Belum ada dompet terdaftar. Tambah dompet baru untuk mengkategorikan uang kamu!') }}</p>
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="text-stone-600 dark:text-stone-300 border-b border-clay-100 dark:border-stone-800/60">
                                        <tr>
                                            <th class="px-2 sm:px-4 py-3.5 font-bold text-xs">{{ __('Nama Dompet') }}</th>
                                            <th class="px-2 sm:px-4 py-3.5 font-bold text-xs text-right">{{ __('Saldo') }}</th>
                                            <th class="px-2 sm:px-4 py-3.5 font-bold text-xs text-center hidden sm:table-cell">{{ __('Jumlah Transaksi') }}</th>
                                            <th class="px-2 sm:px-4 py-3.5 font-bold text-xs text-center">{{ __('Aksi') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-clay-100 dark:divide-stone-800/60">
                                        @php $rupiah = \App\Services\PeriodReport::rupiah(...); @endphp
                                        @foreach ($wallets as $wallet)
                                            @php
                                                $balance = $wallet->balance();
                                                $balanceInput = str_replace('.00', '', number_format($balance, 2, '.', ''));
                                                $transactionCount = $wallet->transactions_count + $wallet->transfer_in_transactions_count;
                                                $changes = collect($transferEffects[$wallet->id] ?? [])
                                                    ->map(fn ($change, $id) => ($other = $wallets->find($id)) && $change != 0
                                                        ? $other->name.' '.$rupiah($other->balance()).' → '.$rupiah($other->balance() + $change) : null)
                                                    ->filter()->implode(', ');

                                                $deleteMessage = $transactionCount ? __('Hapus dompet :wallet?', ['wallet' => $wallet->name]) : __('Hapus dompet ini?')
                                                    .($balance == 0 ? '' : ' '.__('Saldonya, :amount, ikut hilang dari total uangmu.', ['amount' => $rupiah($balance)]));
                                                $deleteChoices = $transactionCount ? ['name' => 'transactions', 'options' => [
                                                    [
                                                        'value' => 'keep',
                                                        'label' => __('Dompetnya saja'),
                                                        'note' => __('Transaksinya pindah ke Tanpa Dompet.').($balance == 0 ? '' : ' '.__('Saldonya, :amount, tetap dihitung di sana.', ['amount' => $rupiah($balance)])),
                                                    ],
                                                    [
                                                        'value' => 'delete',
                                                        'label' => __('Dompet dan :count transaksinya', ['count' => $transactionCount]),
                                                        'note' => __('Transaksinya juga hilang dari laporan.').($changes === '' ? '' : ' '.__('Transfernya ikut terhapus, jadi saldo dompet lain berubah: :changes.', ['changes' => $changes])),
                                                    ],
                                                ]] : null;
                                            @endphp
                                            @php $isFailedEdit = $errors->hasAny(['wallet_name', 'wallet_balance']) && old('editing_id') == $wallet->id; @endphp
                                            <tr x-data="{ editing: {{ $isFailedEdit ? 'true' : 'false' }} }" class="text-stone-700 dark:text-stone-300 hover:bg-clay-500/5 transition-colors">
                                                <td class="px-2 sm:px-4 py-3.5 font-semibold text-stone-900 dark:text-white">
                                                    <span x-show="! editing">{{ $wallet->name }}</span>
                                                    <form x-show="editing" @if (! $isFailedEdit) style="display: none" @endif method="POST" action="{{ route('wallets.update', $wallet) }}" class="space-y-2 min-w-[11rem]">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="editing_id" value="{{ $wallet->id }}">
                                                        <input type="text" name="wallet_name" x-ref="name" required maxlength="255" aria-label="{{ __('Nama Dompet') }}"
                                                               value="{{ $isFailedEdit ? old('wallet_name') : $wallet->name }}" @keydown.escape="editing = false"
                                                               class="block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 text-sm">
                                                        <label class="block text-xs font-semibold text-stone-600 dark:text-stone-400">
                                                            {{ __('Saldo Sekarang (Rp)') }}
                                                            <input type="number" name="wallet_balance" min="{{ min(0, $balance) }}" step="any" inputmode="decimal"
                                                                   value="{{ $isFailedEdit ? old('wallet_balance') : $balanceInput }}" @keydown.escape="editing = false" aria-describedby="balance_hint_{{ $wallet->id }}"
                                                                   class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 text-sm">
                                                        </label>
                                                        <input type="hidden" name="wallet_balance_before" value="{{ $isFailedEdit ? old('wallet_balance_before') : $balanceInput }}">
                                                        <p id="balance_hint_{{ $wallet->id }}" class="text-xs font-normal text-stone-500 dark:text-stone-400">{{ __('Isi uang yang benar-benar ada sekarang. Selisihnya tidak dihitung sebagai pemasukan atau pengeluaran.') }}</p>
                                                        @if ($isFailedEdit)
                                                            <p class="text-sm text-blush-500 font-semibold">{{ $errors->first('wallet_name') ?: $errors->first('wallet_balance') }}</p>
                                                        @endif
                                                        <div class="flex gap-2">
                                                            <button type="submit" class="rounded-full bg-clay-600 hover:bg-clay-700 px-3.5 py-1.5 text-xs font-bold text-white transition-colors">{{ __('Simpan') }}</button>
                                                            <button type="button" @click="editing = false" class="rounded-full bg-stone-100 hover:bg-stone-200 dark:bg-stone-800 dark:hover:bg-stone-700 px-3 py-1.5 text-xs font-bold text-stone-700 dark:text-stone-300 transition-colors">{{ __('Batal') }}</button>
                                                        </div>
                                                    </form>
                                                </td>
                                                <td class="px-2 sm:px-4 py-3.5 text-right whitespace-nowrap font-extrabold {{ $balance >= 0 ? 'text-stone-900 dark:text-white' : 'text-blush-600 dark:text-blush-400' }}">
                                                    Rp {{ number_format($balance, 0, ',', '.') }}
                                                </td>
                                                <td class="px-2 sm:px-4 py-3.5 text-center font-medium hidden sm:table-cell">{{ $transactionCount }}</td>
                                                <td class="px-2 sm:px-4 py-3.5 text-center whitespace-nowrap">
                                                    <button type="button" @click="editing = true; setTimeout(() => { $refs.name.focus(); $refs.name.select(); }, 50)" title="{{ __('Ubah') }}" aria-label="{{ __('Ubah') }} {{ $wallet->name }}"
                                                            class="mr-3 align-middle text-clay-600 hover:text-clay-800 dark:text-clay-400 dark:hover:text-clay-300 transition-colors">
                                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                        </svg>
                                                    </button>
                                                    <form action="{{ route('wallets.destroy', $wallet) }}" method="POST"
                                                          onsubmit="event.preventDefault(); confirmAction(this, @js($deleteMessage), @js($deleteChoices));"
                                                          class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                                class="align-middle text-blush-600 hover:text-blush-800 dark:text-blush-400 dark:hover:text-blush-300 transition-colors"
                                                                title="{{ __('Hapus') }}">
                                                            <svg class="h-5 w-5 mx-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                        @if ($unassigned['count'] > 0 || $unassigned['balance'] != 0)
                                            <tr class="text-stone-500 dark:text-stone-400">
                                                <td class="px-2 sm:px-4 py-3.5 font-semibold italic">
                                                    <a href="{{ route('transactions.index', ['wallet_id' => \App\Models\Transaction::NO_WALLET]) }}" class="underline decoration-dotted underline-offset-4 hover:text-clay-600 dark:hover:text-clay-300">{{ __('Tanpa Dompet') }}</a>
                                                </td>
                                                <td class="px-2 sm:px-4 py-3.5 text-right whitespace-nowrap font-extrabold {{ $unassigned['balance'] >= 0 ? 'text-stone-900 dark:text-white' : 'text-blush-600 dark:text-blush-400' }}">
                                                    Rp {{ number_format($unassigned['balance'], 0, ',', '.') }}
                                                </td>
                                                <td class="px-2 sm:px-4 py-3.5 text-center font-medium hidden sm:table-cell">{{ $unassigned['count'] }}</td>
                                                <td class="px-2 sm:px-4 py-3.5 text-center">-</td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        @endif

                    </div>
                </div>

            </div>

        </div>
    </div>

    @push('scripts')
    <script>
        let currentBudgetLimit = {{ auth()->user()->budgetLimit() }};

        document.addEventListener('DOMContentLoaded', function() {
            updateBudgetUI();
        });

        function getBudgetLimit() {
            return currentBudgetLimit;
        }

        function updateBudgetUI() {
            const limit = getBudgetLimit();
            const spent = {{ auth()->user()->transactions()->where('type', 'expense')->whereMonth('date', now()->month)->whereYear('date', now()->year)->sum('amount') }};
            const percentage = Math.min(Math.round((spent / limit) * 100), 100);

            document.getElementById('budget-limit-text').innerText = @js(__('Limit') . ': ') + formatRupiah(limit);
            document.getElementById('budget-percentage').innerText = percentage + '% ' + @js(__('terpakai'));
            
            const progressBar = document.getElementById('budget-progress-bar');
            progressBar.style.width = percentage + '%';

            const mood = percentage >= 100 ? 'boncos' : (percentage >= 80 ? 'cemas' : 'senang');
            document.querySelectorAll('[data-mood]').forEach(el => el.classList.toggle('hidden', el.dataset.mood !== mood));

            const statusMsg = document.getElementById('budget-status-message');
            if (percentage >= 100) {
                progressBar.className = 'bg-blush-600 h-full rounded-full transition-all duration-500';
                statusMsg.innerText = @js(__('Waduh, anggaran kamu sudah boncos!'));
                statusMsg.className = 'text-sm text-blush-600 dark:text-blush-400 font-bold';
            } else if (percentage >= 80) {
                progressBar.className = 'bg-clay-400 h-full rounded-full transition-all duration-500';
                statusMsg.innerText = @js(__('Hati-hati, sudah mendekati limit!'));
                statusMsg.className = 'text-sm text-clay-500 dark:text-clay-400 font-semibold';
            } else {
                progressBar.className = 'bg-blush-500 h-full rounded-full transition-all duration-500';
                statusMsg.innerText = @js(__('Pengeluaran kamu masih terpantau aman.'));
                statusMsg.className = 'text-sm text-sage-600 dark:text-sage-400 font-semibold';
            }
        }

        function editBudgetLimit() {
            const currentLimit = getBudgetLimit();
            const newLimitStr = prompt(@js(__('Masukkan limit anggaran bulanan baru (Rp):')), currentLimit);
            if (newLimitStr !== null) {
                const newLimit = parseInt(newLimitStr.replace(/\D/g, ''));
                if (!isNaN(newLimit) && newLimit > 0) {
                    fetch('{{ route('profile.budget.update') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ limit: newLimit })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            currentBudgetLimit = data.limit;
                            updateBudgetUI();
                            showToast(data.message, 'success');
                            if (typeof AudioSynth !== 'undefined') {
                                AudioSynth.playTransfer();
                            }
                        } else {
                            showToast(data.message || @js(__('Gagal memperbarui limit anggaran!')), 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast(@js(__('Gagal memperbarui limit anggaran!')), 'error');
                    });
                } else {
                    showToast(@js(__('Masukkan angka limit yang valid!')), 'error');
                }
            }
        }

        function formatRupiah(number) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(number);
        }
    </script>
    @endpush
</x-app-layout>
