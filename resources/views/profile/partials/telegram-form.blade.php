@php
    $settings = $user->telegramSettings();
    $options = [
        'budget' => [__('Peringatan anggaran'), __('Saat pengeluaran bulan ini mencapai 80% dan 100% dari limit')],
        'transaction' => [__('Transaksi baru'), __('Setiap kali kamu menambah transaksi, kecuali lewat import CSV')],
        'reminder' => [__('Pengingat harian'), __('Kalau hari itu kamu belum mencatat apa pun')],
        'weekly' => [__('Laporan mingguan'), __('Setiap Senin, untuk minggu sebelumnya')],
        'monthly' => [__('Laporan bulanan + PDF'), __('Setiap tanggal 1, untuk bulan sebelumnya')],
    ];
@endphp

<section>
    <header>
        <h2 class="text-lg font-bold text-stone-800 dark:text-stone-100">{{ __('Notifikasi Telegram') }}</h2>
        <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">{{ __('Catat transaksi lewat chat, dan terima laporan serta peringatan langsung di Telegram.') }}</p>
    </header>

    @if (! \App\Services\Telegram\TelegramClient::configured())
        <p class="mt-6 text-sm font-semibold text-stone-500 dark:text-stone-400">{{ __('Fitur Telegram belum diaktifkan di web ini.') }}</p>
    @elseif (! $user->telegram_chat_id)
        <p class="mt-6 text-sm text-stone-600 dark:text-stone-300">{{ __('Tekan tombol di bawah, lalu tekan Start di bot. Tautannya berlaku 15 menit.') }}</p>
        {{-- Setelah kembali dari Telegram, muat ulang supaya statusnya terbaru --}}
        <form method="POST" action="{{ route('telegram.connect') }}" target="_blank" class="mt-4"
              onsubmit="window.addEventListener('focus', () => location.reload(), { once: true })">
            @csrf
            <x-primary-button>{{ __('Hubungkan Telegram') }}</x-primary-button>
        </form>
    @else
        <form method="POST" action="{{ route('telegram.update') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')
            <p class="text-sm font-semibold text-sage-600 dark:text-sage-400">{{ __('Terhubung') }}</p>

            <div class="text-sm text-stone-700 dark:text-stone-300">
                <p class="font-semibold text-stone-800 dark:text-stone-200">{{ __('Kelupaan mencatat? Kirim ke bot, misalnya:') }}</p>
                <ul class="mt-2 space-y-1 border-l-2 border-clay-300 dark:border-clay-700 pl-3">
                    <li>kopi 20rb</li>
                    <li>{{ __('kemarin bensin 50rb') }}</li>
                    <li>{{ __('+ jual baju 150rb') }} <span class="text-stone-500 dark:text-stone-400">({{ __('tanda + untuk pemasukan') }})</span></li>
                </ul>
            </div>

            @foreach ($options as $event => [$label, $description])
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="events[]" value="{{ $event }}" @checked(in_array($event, $settings['events'], true))
                           class="mt-0.5 rounded border-clay-300 dark:border-stone-600 dark:bg-stone-900 text-clay-500 focus:ring-clay-500">
                    <span>
                        <span class="block text-sm font-semibold text-stone-800 dark:text-stone-200">{{ $label }}</span>
                        <span class="block text-xs text-stone-500 dark:text-stone-400">{{ $description }}</span>
                    </span>
                </label>
            @endforeach

            <div>
                <x-input-label for="telegram_hour" :value="__('Jam kirim pengingat dan laporan (WIB)')" />
                <select id="telegram_hour" name="hour"
                        class="mt-1 rounded-lg border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-300 focus:border-clay-500 focus:ring-clay-500 text-sm">
                    @foreach (range(0, 23) as $hour)
                        <option value="{{ $hour }}" @selected($settings['hour'] === $hour)>{{ sprintf('%02d:00', $hour) }}</option>
                    @endforeach
                </select>
            </div>

            <x-primary-button>{{ __('Save') }}</x-primary-button>
        </form>

        <form method="POST" action="{{ route('telegram.disconnect') }}" class="mt-4">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-semibold text-blush-600 dark:text-blush-400 hover:underline">{{ __('Putuskan') }}</button>
        </form>
    @endif
</section>
