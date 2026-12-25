<x-app-layout>
    <x-slot name="title">{{ __('Categories') }}</x-slot>
    <x-slot name="header">
        <h2 class="text-xl font-extrabold text-stone-800 dark:text-stone-200">{{ __('Kelola Kategori') }}</h2>
    </x-slot>

    @php
        $inputClass = 'rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 shadow-sm text-sm';
        $editingId = old('editing_id');
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-screen-xl px-4 sm:px-6 lg:px-10 grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            <!-- Form tambah -->
            <div class="glass-card p-6 shadow-sm">
                <h3 class="font-bold text-stone-800 dark:text-stone-200 mb-4">{{ __('Tambah Kategori Baru') }}</h3>

                <form method="POST" action="{{ route('categories.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="name" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">{{ __('Nama Kategori') }}</label>
                        <input type="text" name="name" id="name" required maxlength="255" value="{{ $editingId ? '' : old('name') }}"
                               placeholder="{{ __('misal: Jajan Kopi, Bonus') }}" class="mt-1 block w-full {{ $inputClass }}">
                    </div>
                    <div class="flex gap-3">
                        <div class="flex-1">
                            <label for="type" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">{{ __('Tipe') }}</label>
                            <select name="type" id="type" class="mt-1 block w-full {{ $inputClass }}">
                                <option value="expense" @selected(old('type') !== 'income')>{{ __('Pengeluaran') }}</option>
                                <option value="income" @selected(old('type') === 'income')>{{ __('Pemasukan') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="color" class="block text-sm font-semibold text-stone-700 dark:text-stone-300">{{ __('Warna') }}</label>
                            <input type="color" name="color" id="color" value="{{ $editingId ? '#CC6B45' : old('color', '#CC6B45') }}"
                                   class="mt-1 block h-10 w-14 cursor-pointer rounded-lg bg-transparent p-0">
                        </div>
                    </div>

                    @if (! $editingId)
                        @foreach ($errors->all() as $error)
                            <p class="text-sm text-blush-500 font-semibold">{{ $error }}</p>
                        @endforeach
                    @endif

                    <button type="submit"
                            class="w-full rounded-full bg-clay-500 px-4 py-2 text-sm font-bold text-white hover:bg-clay-600 transition-colors shadow-sm glow-clay">
                        {{ __('+ Simpan Kategori') }}
                    </button>
                </form>
            </div>

            <!-- Daftar per tipe -->
            <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                @foreach (['expense' => __('Pengeluaran'), 'income' => __('Pemasukan')] as $type => $label)
                    <div class="glass-card p-6 shadow-sm">
                        <h3 class="font-bold mb-2 {{ $type === 'income' ? 'text-sage-600 dark:text-sage-400' : 'text-blush-600 dark:text-blush-400' }}">{{ $label }}</h3>

                        <ul class="divide-y divide-clay-100 dark:divide-stone-800/60">
                            @forelse ($categories->get($type, []) as $category)
                                @php $isFailedEdit = $editingId == $category->id; @endphp
                                <li class="py-3" x-data="{ editing: {{ $isFailedEdit ? 'true' : 'false' }} }">
                                    <div x-show="! editing" class="flex items-center gap-3">
                                        <span class="w-4 h-4 rounded-full shrink-0" style="background-color: {{ $category->color }}"></span>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-semibold text-stone-900 dark:text-white break-words">{{ $category->name }}</p>
                                            <p class="text-xs text-stone-400 dark:text-stone-500">{{ __('Dipakai di :count transaksi', ['count' => $category->transactions_count]) }}</p>
                                        </div>
                                        <button type="button" @click="editing = true" title="{{ __('Ubah') }}" aria-label="{{ __('Ubah') }} {{ $category->name }}"
                                                class="text-clay-600 hover:text-clay-800 dark:text-clay-400 dark:hover:text-clay-300 transition-colors">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                        <form action="{{ route('categories.destroy', $category) }}" method="POST" class="flex"
                                              onsubmit="event.preventDefault(); confirmAction(this, @js(__('Hapus kategori ini? Transaksinya tidak ikut terhapus, tapi jadi tanpa kategori.')));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="{{ __('Hapus') }}" aria-label="{{ __('Hapus') }} {{ $category->name }}"
                                                    class="text-blush-600 hover:text-blush-800 dark:text-blush-400 dark:hover:text-blush-300 transition-colors">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>

                                    <form x-show="editing" @if (! $isFailedEdit) style="display: none" @endif
                                          method="POST" action="{{ route('categories.update', $category) }}" class="space-y-3">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="editing_id" value="{{ $category->id }}">
                                        <div class="flex items-center gap-2">
                                            <input type="color" name="color" aria-label="{{ __('Warna') }}" value="{{ $isFailedEdit ? old('color') : $category->color }}"
                                                   class="h-9 w-10 shrink-0 cursor-pointer rounded-lg bg-transparent p-0">
                                            <input type="text" name="name" aria-label="{{ __('Nama Kategori') }}" required maxlength="255"
                                                   value="{{ $isFailedEdit ? old('name') : $category->name }}" class="w-full min-w-0 {{ $inputClass }}">
                                        </div>
                                        @if ($isFailedEdit)
                                            @foreach ($errors->all() as $error)
                                                <p class="text-sm text-blush-500 font-semibold">{{ $error }}</p>
                                            @endforeach
                                        @endif
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="editing = false"
                                                    class="rounded-full bg-stone-100 hover:bg-stone-200 dark:bg-stone-800 dark:hover:bg-stone-700 px-3 py-1.5 text-xs font-bold text-stone-700 dark:text-stone-300 transition-colors">{{ __('Batal') }}</button>
                                            <button type="submit"
                                                    class="rounded-full bg-clay-500 hover:bg-clay-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition-colors">{{ __('Simpan') }}</button>
                                        </div>
                                    </form>
                                </li>
                            @empty
                                <li class="py-6 text-center text-sm text-stone-400 dark:text-stone-500">{{ __('Belum ada kategori.') }}</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
