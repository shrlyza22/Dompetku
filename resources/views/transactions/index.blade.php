<x-app-layout>
    <x-slot name="title">{{ __('Transaksi') }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-bold text-stone-900 dark:text-white">{{ __('Transaksi') }}</h1>
            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                <button type="button" onclick="openImportModal()" class="btn-quiet px-3 sm:px-4">{{ __('Import CSV') }}</button>
                <a href="{{ route('transactions.export.csv', request()->query()) }}" class="btn-quiet px-3 sm:px-4">{{ __('Ekspor CSV') }}</a>
                <a href="{{ route('transactions.export.pdf', request()->query()) }}" class="btn-quiet px-3 sm:px-4">{{ __('Ekspor PDF') }}</a>
                {{-- Di HP memakai tombol + di pojok layar --}}
                <button type="button" onclick="openCreateModal()" class="btn-main hidden lg:inline-flex">{{ __('Tambah Transaksi') }}</button>
            </div>
        </div>
    </x-slot>

    <div class="pt-6 pb-24">
        <div class="page">

            @php
                $isFiltered = request()->anyFilled(['search', 'type', 'wallet_id', 'category_id', 'start_date', 'end_date']);
                $field = 'mt-1 block w-full rounded-lg border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 dark:text-stone-200 focus:border-clay-500 focus:ring-clay-500 text-sm';
                $label = 'block text-sm font-semibold text-stone-700 dark:text-stone-300';
            @endphp

            <div class="xl:grid xl:grid-cols-[minmax(0,1fr)_20rem] xl:gap-x-10 xl:items-start">

            <!-- Cari dan saring. Di layar lebar jadi panel di samping daftar yang selalu terbuka. -->
            <form method="GET" action="{{ route('transactions.index') }}" class="xl:order-last xl:sticky xl:top-24 xl:mt-7 xl:panel xl:p-5"
                  x-data="{ open: {{ request()->anyFilled(['type', 'wallet_id', 'category_id', 'start_date', 'end_date']) ? 'true' : 'false' }} }">
                <div class="flex flex-wrap gap-2.5">
                    <input type="search" name="search" id="search" value="{{ request('search') }}" placeholder="{{ __('Cari Transaksi') }}" aria-label="{{ __('Cari Transaksi') }}"
                           class="min-w-0 flex-1 basis-32 rounded-full border-stone-300 dark:border-stone-700 bg-white dark:bg-stone-900 dark:text-stone-200 focus:border-clay-500 focus:ring-clay-500 text-sm px-4">
                    <button type="submit" class="btn-quiet">{{ __('Cari') }}</button>
                    <button type="button" class="btn-quiet xl:hidden" @click="open = ! open" :aria-expanded="open" aria-controls="filters">{{ __('Saring') }}</button>
                    @if ($isFiltered)
                        <a href="{{ route('transactions.index') }}" class="self-center px-2 text-sm font-semibold text-clay-600 dark:text-clay-300 hover:underline">{{ __('Reset') }}</a>
                    @endif
                </div>

                <div id="filters" x-show="open" class="mt-4 grid grid-cols-2 lg:grid-cols-5 xl:!grid xl:grid-cols-2 gap-3" @unless (request()->anyFilled(['type', 'wallet_id', 'category_id', 'start_date', 'end_date'])) style="display: none" @endunless>
                    <div class="col-span-2 sm:col-span-1 xl:col-span-2">
                        <label for="type" class="{{ $label }}">{{ __('Tipe') }}</label>
                        <select name="type" id="type" class="{{ $field }}">
                            <option value="">{{ __('Semua Tipe') }}</option>
                            <option value="income" @selected(request('type') === 'income')>{{ __('Pemasukan') }}</option>
                            <option value="expense" @selected(request('type') === 'expense')>{{ __('Pengeluaran') }}</option>
                            <option value="transfer" @selected(request('type') === 'transfer')>{{ __('Transfer') }}</option>
                        </select>
                    </div>
                    <div class="xl:col-span-2">
                        <label for="wallet_id" class="{{ $label }}">{{ __('Dompet') }}</label>
                        <select name="wallet_id" id="wallet_id" class="{{ $field }}">
                            <option value="">{{ __('Semua Dompet') }}</option>
                            @foreach ($wallets as $wallet)
                                <option value="{{ $wallet->id }}" @selected(request('wallet_id') == $wallet->id)>{{ $wallet->name }}</option>
                            @endforeach
                            <option value="{{ \App\Models\Transaction::NO_WALLET }}" @selected(request('wallet_id') === \App\Models\Transaction::NO_WALLET)>{{ __('Tanpa Dompet') }}</option>
                        </select>
                    </div>
                    <div class="xl:col-span-2">
                        <label for="category_id" class="{{ $label }}">{{ __('Kategori') }}</label>
                        <select name="category_id" id="category_id" class="{{ $field }}">
                            <option value="">{{ __('Semua Kategori') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }} ({{ $category->type === 'income' ? __('Pemasukan') : __('Pengeluaran') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="start_date" class="{{ $label }}">{{ __('Mulai Tanggal') }}</label>
                        <input type="date" name="start_date" id="start_date" value="{{ request('start_date') }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="end_date" class="{{ $label }}">{{ __('Sampai Tanggal') }}</label>
                        <input type="date" name="end_date" id="end_date" value="{{ request('end_date') }}" class="{{ $field }}">
                    </div>
                </div>
            </form>

            <div class="min-w-0">
            @if ($transactions->isEmpty())
                <x-maskot :mood="$isFiltered ? 'cemas' : 'tidur'" class="w-40 h-auto mx-auto mt-14" />
                <p class="pt-4 pb-16 text-center text-stone-600 dark:text-stone-400">
                    {{ $isFiltered ? __('Tidak ada transaksi yang cocok dengan filter pencarian.') : __('Belum ada transaksi. Yuk catat pengeluaran pertama!') }}
                </p>
            @else
                <!-- Dikelompokkan per hari, seperti mutasi bank -->
                @foreach ($transactions->groupBy(fn ($trx) => $trx->date->toDateString()) as $day => $items)
                    @php $date = $items->first()->date; @endphp
                    <section class="mt-7">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 pb-2 border-b border-stone-300 dark:border-stone-700">
                            <h2 class="font-bold text-stone-900 dark:text-white">
                                {{ $date->isToday() ? __('Hari ini') : ($date->isYesterday() ? __('Kemarin') : $date->translatedFormat('l, j F Y')) }}
                            </h2>
                            <p class="text-sm tabular-nums text-stone-600 dark:text-stone-400">
                                @if ($dayTotals[$day]['income'] ?? 0)
                                    <span class="mr-3">{{ __('Masuk') }} {{ $rupiah($dayTotals[$day]['income']) }}</span>
                                @endif
                                @if ($dayTotals[$day]['expense'] ?? 0)
                                    <span>{{ __('Keluar') }} {{ $rupiah($dayTotals[$day]['expense']) }}</span>
                                @endif
                            </p>
                        </div>
                        <ul class="divide-y divide-stone-200 dark:divide-stone-800">
                            @foreach ($items as $trx)
                                @php $negative = \App\Services\NegativeBalance::causedByDeleting($trx, $wallets); @endphp
                                <li class="flex flex-wrap sm:flex-nowrap items-start sm:items-center gap-x-4 py-3">
                                    <x-transaction-summary :trx="$trx" />
                                    <div class="flex w-full sm:w-auto justify-end gap-1 -mt-7 -mb-2 sm:my-0 -mr-2">
                                        <button type="button" onclick="openEditModal({{ json_encode($trx->toModalData()) }})"
                                                class="rounded-lg p-2 text-stone-500 hover:text-clay-600 hover:bg-stone-100 dark:text-stone-400 dark:hover:text-clay-300 dark:hover:bg-stone-800 transition-colors"
                                                title="{{ __('Ubah') }}" aria-label="{{ __('Ubah') }} {{ $trx->title }}">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <form action="{{ route('transactions.destroy', $trx) }}" method="POST"
                                              onsubmit="event.preventDefault(); confirmAction(this, @js(__('Hapus transaksi ini?') . ($negative ? ' ' . __('Saldo :wallet nanti jadi minus :amount.', ['wallet' => $negative['wallet']->name, 'amount' => $rupiah(abs($negative['balance']))]) : '')));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg p-2 text-stone-500 hover:text-blush-600 hover:bg-stone-100 dark:text-stone-400 dark:hover:text-blush-300 dark:hover:bg-stone-800 transition-colors"
                                                    title="{{ __('Hapus') }}" aria-label="{{ __('Hapus') }} {{ $trx->title }}">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach

                @if ($transactions->hasPages())
                    <div class="mt-8">{{ $transactions->links() }}</div>
                @endif
            @endif
            </div>
            </div>
        </div>
    </div>

    <!-- Form transaksi -->
    <div id="transactionModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-stone-950/40 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>

        <!-- Modal Wrapper -->
        <div class="flex min-h-screen items-center justify-center p-4">
            <div class="relative w-full max-w-lg popup p-6 transform transition-all scale-95 opacity-0 duration-300 ease-out z-10" id="modalBox">

                <!-- Close Button -->
                <button class="absolute top-4 right-4 text-stone-400 hover:text-stone-600 dark:hover:text-white transition-colors" onclick="closeModal()">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <h3 class="text-lg font-bold text-stone-900 dark:text-white mb-6" id="modalTitle">{{ __('Tambah Transaksi') }}</h3>

                <form id="transactionForm" method="POST" class="space-y-4">
                    @csrf
                    <!-- Method Spoofing and Mode Indicators -->
                    <input type="hidden" id="formMethod" name="_method" value="POST">
                    <input type="hidden" id="isEdit" name="is_edit" value="0">
                    <input type="hidden" id="transactionId" name="transaction_id" value="">

                    <!-- Type Selector -->
                    <div>
                        <label for="modal_type" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Tipe') }}</label>
                        <select name="type" id="modal_type" onchange="toggleTransferFields()" class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">
                            <option value="expense" {{ old('type') === 'expense' ? 'selected' : '' }}>{{ __('Pengeluaran') }}</option>
                            <option value="income" {{ old('type') === 'income' ? 'selected' : '' }}>{{ __('Pemasukan') }}</option>
                            <option value="transfer" {{ old('type') === 'transfer' ? 'selected' : '' }}>{{ __('Transfer Antar Dompet') }}</option>
                        </select>
                        @error('type') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Wallet Selector -->
                    <div>
                        <label for="modal_wallet_id" id="walletLabel" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Dompet (Wallet)') }}</label>
                        <select name="wallet_id" id="modal_wallet_id" class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">
                            @foreach($wallets as $wallet)
                                <option value="{{ $wallet->id }}" {{ old('wallet_id') == $wallet->id ? 'selected' : '' }}>
                                    {{ $wallet->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('wallet_id') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Target Wallet Selector (Transfer Only) -->
                    <div id="targetWalletGroup" class="hidden">
                        <label for="modal_target_wallet_id" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Dompet Tujuan (To)') }}</label>
                        <select name="target_wallet_id" id="modal_target_wallet_id" class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">
                            @foreach($wallets as $wallet)
                                <option value="{{ $wallet->id }}" {{ old('target_wallet_id') == $wallet->id ? 'selected' : '' }}>
                                    {{ $wallet->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('target_wallet_id') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Category Selector (Dynamic) -->
                    <div id="categoryGroup">
                        <div class="flex justify-between items-center mb-1">
                            <label for="modal_category_id" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Kategori') }}</label>
                            <button type="button" onclick="toggleAddCategoryForm()"
                                    class="text-xs font-bold text-clay-600 hover:text-clay-700 dark:text-clay-400 flex items-center gap-1 transition-colors">
                                <span>{{ __('+ Kategori Baru') }}</span>
                            </button>
                        </div>
                        <select name="category_id" id="modal_category_id" class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">
                            <option value="" data-type="all">{{ __('Pilih Kategori') }} ({{ __('opsional') }})</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" data-type="{{ $category->type }}">
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror

                        <!-- Dynamic inline Category Creation Form (Collapsible) -->
                        <div id="inlineCategoryForm" class="hidden mt-3 p-4 rounded-xl border border-clay-200/60 dark:border-stone-700/60 bg-clay-500/5 space-y-3 transition-all duration-300">
                            <h4 class="text-xs font-extrabold text-stone-800 dark:text-stone-200">{{ __('Buat Kategori Kustom') }}</h4>
                            
                            <div>
                                <label for="new_cat_name" class="block text-[11px] font-bold text-stone-500 dark:text-stone-400 mb-1">{{ __('Nama Kategori') }}</label>
                                <input type="text" id="new_cat_name" placeholder="{{ __('misal: Jajan Kopi, Bonus') }}" 
                                       class="block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 text-xs py-1.5 px-3">
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-stone-500 dark:text-stone-400 mb-1.5">{{ __('Pilih Warna') }}</label>
                                <div class="grid grid-cols-6 gap-1.5">
                                    @php
                                        $palette = ['#CC6B45', '#C85B6D', '#D19A3F', '#7F9457', '#4F7C82', '#8A7F76'];
                                    @endphp
                                    @foreach($palette as $color)
                                        <button type="button" onclick="selectPresetColorInline('{{ $color }}')"
                                                class="preset-inline-btn w-6 h-6 rounded-full border-2 border-transparent transition-transform hover:scale-110 focus:outline-none"
                                                style="background-color: {{ $color }};" data-color="{{ $color }}"></button>
                                    @endforeach
                                </div>
                                <div class="flex items-center gap-2 mt-2">
                                    <input type="color" id="new_cat_color_picker" oninput="syncInlineColorPicker(this.value)"
                                           class="w-8 h-8 border-0 p-0 cursor-pointer rounded bg-transparent">
                                    <input type="text" id="new_cat_color_input" value="#CC6B45" placeholder="#CC6B45"
                                           class="rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 text-xs py-1 px-2.5 flex-1">
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 pt-1">
                                <button type="button" onclick="toggleAddCategoryForm()"
                                        class="rounded-full bg-stone-100 hover:bg-stone-200 dark:bg-stone-800 dark:hover:bg-stone-700 px-3 py-1.5 text-xs font-bold text-stone-700 dark:text-stone-300 transition-colors">
                                    {{ __('Batal') }}
                                </button>
                                <button type="button" onclick="submitInlineCategory()"
                                        class="rounded-full bg-clay-600 hover:bg-clay-700 px-3.5 py-1.5 text-xs font-bold text-white transition-colors">
                                    {{ __('Simpan') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Title -->
                    <div>
                        <label for="modal_title" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Judul') }}</label>
                        <input type="text" name="title" id="modal_title" value="{{ old('title') }}" placeholder="{{ __('misal: Makan siang / Gaji bulanan') }}"
                               class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">
                        @error('title') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Amount -->
                    <div>
                        <label for="modal_amount" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Jumlah (Rp)') }}</label>
                        <input type="number" name="amount" id="modal_amount" value="{{ old('amount') }}" placeholder="{{ __('misal: 50000') }}"
                               class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">
                        @error('amount') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Date -->
                    <div>
                        <label for="modal_date" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Tanggal') }}</label>
                        <input type="date" name="date" id="modal_date" value="{{ old('date', date('Y-m-d')) }}"
                               class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">
                        @error('date') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Description -->
                    <div>
                        <label for="modal_description" class="block text-sm font-bold text-stone-700 dark:text-stone-300">{{ __('Deskripsi') }}</label>
                        <textarea name="description" id="modal_description" rows="3" placeholder="{{ __('Tulis catatan di sini (opsional)...') }}"
                                  class="mt-1 block w-full rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200">{{ old('description') }}</textarea>
                        @error('description') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Peringatan saldo minus. Isinya mengikuti saldo yang dihitung server. -->
                    <input type="hidden" name="confirm_negative" id="confirmNegative" value="">
                    <div id="negativeWarning" role="alert" class="hidden rounded-lg border border-blush-500/40 bg-blush-500/10 p-3 text-sm text-stone-800 dark:text-stone-200">
                        <p class="font-bold">{{ $errors->first('confirm_negative') }}</p>
                        <p class="mt-1">{{ __('Kalau uangnya sebenarnya ada, betulkan saldonya di halaman Dompet.') }}</p>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" onclick="closeModal()"
                                class="rounded-full bg-stone-100 hover:bg-stone-200 dark:bg-stone-800 dark:hover:bg-stone-700 px-4 py-2 text-sm font-bold text-stone-700 dark:text-stone-300 transition-colors">
                            {{ __('Batal') }}
                        </button>
                        <button type="submit" id="transactionSubmit"
                                class="rounded-full bg-clay-600 px-5 py-2 text-sm font-bold text-white hover:bg-clay-700 transition-colors">
                            {{ __('Simpan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- CSV Import Glassmorphic Modal -->
    <div id="importModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-stone-950/40 backdrop-blur-sm transition-opacity" onclick="closeImportModal()"></div>

        <!-- Modal Wrapper -->
        <div class="flex min-h-screen items-center justify-center p-4">
            <div class="relative w-full max-w-md popup p-6 transform transition-all scale-95 opacity-0 duration-300 ease-out z-10" id="importModalBox">

                <!-- Close Button -->
                <button class="absolute top-4 right-4 text-stone-400 hover:text-stone-600 dark:hover:text-white transition-colors" onclick="closeImportModal()">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>

                <h3 class="text-lg font-bold text-stone-900 dark:text-white mb-4">{{ __('Import Transaksi dari CSV') }}</h3>
                <p class="text-xs text-stone-500 dark:text-stone-400 mb-6 leading-relaxed">
                    {{ __('Unggah catatan transaksi keuangan kamu secara massal lewat file CSV. Format kolom file CSV harus sesuai dengan hasil ekspor (Tanggal, Judul, Tipe, Dompet, Kategori, Jumlah, Catatan).') }}
                </p>

                <form action="{{ route('transactions.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label for="csv_file" class="block text-sm font-bold text-stone-700 dark:text-stone-300 mb-2">{{ __('Pilih File CSV') }}</label>
                        <input type="file" name="csv_file" id="csv_file" accept=".csv,.txt" required
                               class="block w-full text-sm text-stone-500 dark:text-stone-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-clay-500/10 file:text-clay-600 hover:file:bg-clay-500/20 border border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 rounded-lg p-2">
                        @error('csv_file') <p class="mt-1 text-sm text-blush-500 font-semibold">{{ $message }}</p> @enderror
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" onclick="closeImportModal()"
                                class="rounded-full bg-stone-100 hover:bg-stone-200 dark:bg-stone-800 dark:hover:bg-stone-700 px-4 py-2 text-sm font-bold text-stone-700 dark:text-stone-300 transition-colors">
                            {{ __('Batal') }}
                        </button>
                        <button type="submit"
                                class="rounded-full bg-clay-600 px-5 py-2 text-sm font-bold text-white hover:bg-clay-700 transition-colors">
                            {{ __('Mulai Import') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // DOM Elements
        const modal = document.getElementById('transactionModal');
        const modalBox = document.getElementById('modalBox');
        const form = document.getElementById('transactionForm');
        const formMethod = document.getElementById('formMethod');
        const isEdit = document.getElementById('isEdit');
        const transactionId = document.getElementById('transactionId');
        const modalTitle = document.getElementById('modalTitle');

        const typeSelect = document.getElementById('modal_type');
        const categorySelect = document.getElementById('modal_category_id');
        const categoryOptions = Array.from(categorySelect.options);

        // Open modal if redirected from FAB on other pages
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('create') === '1') {
                openCreateModal();
            }
            @if ($editTransaction && ! $errors->any())
                openEditModal(@js($editTransaction->toModalData()));
            @endif
        });

        // Dynamic category filter based on selected type
        function filterCategories(selectedValue = '') {
            const selectedType = typeSelect.value;
            categorySelect.innerHTML = '';

            categoryOptions.forEach(option => {
                const optType = option.getAttribute('data-type');
                if (optType === 'all' || optType === selectedType) {
                    categorySelect.appendChild(option);
                }
            });

            if (selectedValue) {
                categorySelect.value = selectedValue;
            }
        }

        function toggleTransferFields() {
            const type = typeSelect.value;
            const walletLabel = document.getElementById('walletLabel');
            const targetWalletGroup = document.getElementById('targetWalletGroup');
            const categoryGroup = document.getElementById('categoryGroup');

            if (type === 'transfer') {
                walletLabel.innerText = "{{ __('Dompet Asal (From)') }}";
                targetWalletGroup.classList.remove('hidden');
                categoryGroup.classList.add('hidden');
            } else {
                walletLabel.innerText = "{{ __('Dompet (Wallet)') }}";
                targetWalletGroup.classList.add('hidden');
                categoryGroup.classList.remove('hidden');
            }
        }

        // Trigger category filtering when type select changes
        typeSelect.addEventListener('change', () => {
            toggleTransferFields();
            filterCategories();
            categorySelect.value = '';
        });

        function showNegativeWarning(key) {
            document.getElementById('confirmNegative').value = key;
            document.getElementById('negativeWarning').classList.toggle('hidden', ! key);
            document.getElementById('transactionSubmit').innerText = key ? @js(__('Tetap Simpan')) : @js(__('Simpan'));
            if (key) {
                setTimeout(() => document.getElementById('transactionSubmit').focus(), 50);
            }
        }

        // Jumlah, dompet, atau tanggalnya diganti, jadi peringatannya sudah tidak cocok
        ['modal_type', 'modal_wallet_id', 'modal_target_wallet_id', 'modal_amount', 'modal_date'].forEach(id => {
            document.getElementById(id).addEventListener('input', () => showNegativeWarning(''));
        });

        // Open Create Modal
        function openCreateModal() {
            modalTitle.innerText = "{{ __('Tambah Transaksi Baru') }}";
            form.action = "{{ route('transactions.store') }}";
            formMethod.value = "POST";
            isEdit.value = "0";
            transactionId.value = "";

            // Reset inputs
            form.reset();
            showNegativeWarning('');
            const localDate = new Date();
            const offset = localDate.getTimezoneOffset();
            const localISODate = new Date(localDate.getTime() - (offset * 60 * 1000)).toISOString().substring(0, 10);
            document.getElementById('modal_date').value = localISODate;

            toggleTransferFields();
            filterCategories();

            // Display Modal
            modal.classList.remove('hidden');
            setTimeout(() => {
                modalBox.classList.remove('scale-95', 'opacity-0');
            }, 10);
        }

        // Open Edit Modal
        function openEditModal(trx) {
            modalTitle.innerText = "{{ __('Ubah Transaksi') }}";
            form.action = `/transactions/${trx.id}`;
            formMethod.value = "PUT";
            isEdit.value = "1";
            transactionId.value = trx.id;

            showNegativeWarning('');

            // Fill inputs
            typeSelect.value = trx.type;
            document.getElementById('modal_wallet_id').value = trx.wallet_id || '';
            document.getElementById('modal_target_wallet_id').value = trx.target_wallet_id || '';
            document.getElementById('modal_title').value = trx.title;
            document.getElementById('modal_amount').value = Math.floor(trx.amount);
            document.getElementById('modal_date').value = trx.date;
            document.getElementById('modal_description').value = trx.description || '';

            toggleTransferFields();
            // Filter and select Category
            filterCategories(trx.category_id || '');

            // Display Modal
            modal.classList.remove('hidden');
            setTimeout(() => {
                modalBox.classList.remove('scale-95', 'opacity-0');
            }, 10);
        }

        // Close Modal with smooth scaling transition
        function closeModal() {
            modalBox.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 250);
        }

        // Auto-reopen modal if there are Laravel validation errors on redirect
        @if ($errors->has('csv_file'))
            window.addEventListener('DOMContentLoaded', () => openImportModal());
        @elseif ($errors->any())
            window.addEventListener('DOMContentLoaded', () => {
                const mode = "{{ old('is_edit') }}";
                if (mode === "1") {
                    // Reopen Edit mode modal with old input values
                    openEditModal({
                        id: @js(old('transaction_id')),
                        type: @js(old('type')),
                        wallet_id: @js(old('wallet_id')),
                        target_wallet_id: @js(old('target_wallet_id')),
                        category_id: @js(old('category_id')),
                        title: @js(old('title')),
                        amount: @js(old('amount')),
                        date: @js(old('date')),
                        description: @js(old('description'))
                    });
                } else {
                    // Reopen Create mode modal with old input values
                    openCreateModal();
                    // Restore inputs manually after reset
                    typeSelect.value = @js(old('type', 'expense'));
                    document.getElementById('modal_wallet_id').value = @js(old('wallet_id'));
                    document.getElementById('modal_target_wallet_id').value = @js(old('target_wallet_id'));
                    document.getElementById('modal_title').value = @js(old('title'));
                    document.getElementById('modal_amount').value = @js(old('amount'));
                    document.getElementById('modal_date').value = @js(old('date'));
                    document.getElementById('modal_description').value = @js(old('description'));
                    toggleTransferFields();
                    filterCategories(@js(old('category_id')));
                }
                @error('confirm_negative')
                    showNegativeWarning(@js(old('confirm_negative')));
                @enderror
            });
        @endif
        // Import Modal Controls
        const importModal = document.getElementById('importModal');
        const importModalBox = document.getElementById('importModalBox');

        function openImportModal() {
            importModal.classList.remove('hidden');
            setTimeout(() => {
                importModalBox.classList.remove('scale-95', 'opacity-0');
            }, 10);
        }

        function closeImportModal() {
            importModalBox.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                importModal.classList.add('hidden');
            }, 250);
        }

        // Inline category forms scripts
        function toggleAddCategoryForm() {
            const form = document.getElementById('inlineCategoryForm');
            form.classList.toggle('hidden');
            if (!form.classList.contains('hidden')) {
                selectPresetColorInline('#CC6B45');
                document.getElementById('new_cat_name').focus();
            }
        }

        function selectPresetColorInline(color) {
            document.getElementById('new_cat_color_input').value = color;
            document.getElementById('new_cat_color_picker').value = color;
            
            const btns = document.querySelectorAll('.preset-inline-btn');
            btns.forEach(btn => {
                if (btn.getAttribute('data-color') === color) {
                    btn.classList.add('border-stone-800', 'dark:border-white', 'scale-110');
                } else {
                    btn.classList.remove('border-stone-800', 'dark:border-white', 'scale-110');
                }
            });
        }

        function syncInlineColorPicker(color) {
            document.getElementById('new_cat_color_input').value = color;
            const btns = document.querySelectorAll('.preset-inline-btn');
            btns.forEach(btn => btn.classList.remove('border-stone-800', 'dark:border-white', 'scale-110'));
        }

        function submitInlineCategory() {
            const nameInput = document.getElementById('new_cat_name');
            const colorInput = document.getElementById('new_cat_color_input');
            const typeInput = document.getElementById('modal_type');

            const name = nameInput.value.trim();
            const color = colorInput.value.trim();
            const type = typeInput ? typeInput.value : 'expense';

            if (!name) {
                showToast(@js(__('Nama kategori wajib diisi!')), "error");
                nameInput.focus();
                return;
            }

            fetch("{{ route('categories.store') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    "Accept": "application/json"
                },
                body: JSON.stringify({ name, color, type })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (typeof AudioSynth !== 'undefined') {
                        AudioSynth.playTransfer();
                    }
                    
                    const select = document.getElementById('modal_category_id');
                    const option = document.createElement('option');
                    option.value = data.category.id;
                    option.text = data.category.name;
                    option.setAttribute('data-type', data.category.type);
                    select.appendChild(option);

                    nameInput.value = '';
                    toggleAddCategoryForm();

                    if (typeof categoryOptions !== 'undefined') {
                        categoryOptions.push(option);
                    }
                    filterCategories(data.category.id);

                    showToast(data.message, "success");
                } else {
                    showToast(data.message || @js(__('Gagal menyimpan kategori!')), "error");
                }
            })
            .catch(error => {
                console.error("Error creating category:", error);
                showToast(@js(__('Terjadi kesalahan sistem!')), "error");
            });
        }
    </script>
    @endpush
</x-app-layout>
