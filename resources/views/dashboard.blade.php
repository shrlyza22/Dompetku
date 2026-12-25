<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }}</x-slot>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <h1 class="font-bold text-xl text-stone-900 dark:text-white leading-tight">
                {{ __('Halo, :name', ['name' => auth()->user()->name]) }}
            </h1>
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <select name="month" aria-label="{{ __('Bulan') }}" onchange="this.form.submit()"
                        class="rounded-xl border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200 text-xs font-bold focus:border-clay-500 focus:ring-clay-500 py-1.5 pl-3 pr-8">
                    @foreach($availableMonths as $num => $name)
                        <option value="{{ $num }}" {{ $month == $num ? 'selected' : '' }}>
                            {{ __($name) }}
                        </option>
                    @endforeach
                </select>
                <select name="year" aria-label="{{ __('Tahun') }}" onchange="this.form.submit()"
                        class="rounded-xl border-clay-200 dark:border-stone-700 dark:bg-stone-900/60 dark:text-stone-200 text-xs font-bold focus:border-clay-500 focus:ring-clay-500 py-1.5 pl-3 pr-8">
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </x-slot>
    <x-slot name="footer">1</x-slot>

    <div class="pt-6 md:pt-10 pb-24">
        <div class="max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-10">

            <!-- Saldo -->
            <section class="grid grid-cols-1 lg:grid-cols-5 gap-x-10 gap-y-8 lg:items-end">
                <div class="lg:col-span-3">
                    <p class="text-sm font-semibold text-stone-600 dark:text-stone-400">{{ __('Uang kamu sekarang') }}</p>
                    <p class="mt-1 text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight tabular-nums break-words {{ $netBalance < 0 ? 'text-blush-600 dark:text-blush-400' : 'text-stone-900 dark:text-white' }}">{{ $rupiah($netBalance) }}</p>

                    <div class="flex items-end justify-between gap-4">
                        <div class="min-w-0">
                            <p class="mt-4 text-base text-stone-700 dark:text-stone-300">
                                @if (! $isCurrentMonth)
                                    {{ __('Kamu mengeluarkan :amount di :month.', ['amount' => $rupiah($totalExpense), 'month' => $monthName]) }}
                                @elseif ($budgetLeft < 0)
                                    {{ __('Anggaran bulan ini sudah lewat :amount.', ['amount' => $rupiah(-$budgetLeft)]) }}
                                @elseif ($daysLeft > 1)
                                    {{ __('Sisa anggaran :amount sampai akhir bulan, sekitar :daily per hari.', ['amount' => $rupiah($budgetLeft), 'daily' => $rupiah($perDay)]) }}
                                @else
                                    {{ __('Sisa anggaran :amount untuk hari terakhir bulan ini.', ['amount' => $rupiah($budgetLeft)]) }}
                                @endif
                            </p>

                            <div class="mt-5 flex flex-wrap items-center gap-2.5">
                                <a href="{{ route('transactions.index', ['create' => 1]) }}" class="btn-main hidden lg:inline-flex">{{ __('Tambah Transaksi') }}</a>
                                @if ($telegramConfigured && ! auth()->user()->isDemo())
                                    @if (auth()->user()->telegram_chat_id)
                                        <form method="POST" action="{{ route('telegram.report') }}" onsubmit="this.querySelector('button').disabled = true">
                                            @csrf
                                            <input type="hidden" name="month" value="{{ $month }}">
                                            <input type="hidden" name="year" value="{{ $year }}">
                                            <button type="submit" class="btn-quiet">{{ __('Kirim ke Telegram') }}</button>
                                        </form>
                                    @else
                                        <a href="{{ route('profile.edit') }}#telegram" class="btn-quiet">{{ __('Hubungkan Telegram') }}</a>
                                    @endif
                                @endif
                                <button type="button" id="share-pdf" data-url="{{ $reportPdfUrl }}" data-name="{{ $reportPdfName }}" class="btn-quiet">{{ __('Bagikan PDF') }}</button>
                            </div>
                        </div>
                        {{-- Naik ke samping saldo, kecuali kalau angkanya terlalu panjang --}}
                        <x-maskot :mood="$mood" class="w-24 sm:w-40 lg:w-48 h-auto shrink-0 {{ strlen($rupiah($netBalance)) <= 15 ? 'sm:-mt-24' : '' }}" />
                    </div>
                </div>

                <dl class="lg:col-span-2 divide-y divide-stone-200 dark:divide-stone-800 border-y border-stone-200 dark:border-stone-800">
                    <div class="flex items-baseline justify-between gap-4 py-3">
                        <dt class="text-sm text-stone-600 dark:text-stone-400">{{ __('Cuan masuk di :month', ['month' => $monthName]) }}</dt>
                        <dd class="text-lg font-bold tabular-nums whitespace-nowrap text-sage-700 dark:text-sage-300">{{ $rupiah($totalIncome) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-3">
                        <dt class="text-sm text-stone-600 dark:text-stone-400">{{ __('Keluar di :month', ['month' => $monthName]) }}</dt>
                        <dd class="text-lg font-bold tabular-nums whitespace-nowrap text-stone-900 dark:text-white">{{ $rupiah($totalExpense) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-3">
                        <dt class="text-sm text-stone-600 dark:text-stone-400">{{ __('Selisih') }}</dt>
                        <dd class="text-lg font-bold tabular-nums whitespace-nowrap {{ $totalIncome < $totalExpense ? 'text-blush-600 dark:text-blush-400' : 'text-stone-900 dark:text-white' }}">{{ $rupiah($totalIncome - $totalExpense) }}</dd>
                    </div>
                </dl>
            </section>

            <div class="grid grid-cols-1 lg:grid-cols-5 gap-x-10 gap-y-10 mt-10">

                <!-- Ke mana uangnya pergi -->
                <section class="lg:col-span-3 panel p-5 sm:p-6">
                    <h2 class="text-lg font-bold text-stone-900 dark:text-white">{{ __('Pengeluaran di :month', ['month' => $monthName]) }}</h2>

                    @if ($totalExpense == 0)
                        <p class="mt-3 text-sm text-stone-600 dark:text-stone-400">{{ __('Belum ada pengeluaran di bulan ini.') }}</p>
                    @else
                        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                            {{ __('Totalnya dari hari ke hari.') }}
                            @if ($isCurrentMonth)
                                {{ __('Garis putus-putus adalah limit anggaranmu, :amount.', ['amount' => $rupiah($budgetLimit)]) }}
                            @endif
                        </p>
                        <div class="relative h-56 mt-4">
                            <canvas id="spendingChart" role="img" aria-label="{{ __('Pengeluaran di :month', ['month' => $monthName]) }}: {{ $rupiah($totalExpense) }}"></canvas>
                        </div>

                        <h3 class="mt-8 font-bold text-stone-900 dark:text-white">{{ __('Paling boncos di mana?') }}</h3>
                        <x-category-bars :items="$expenseByCategory" class="mt-4" />
                    @endif
                </section>

                <!-- Transaksi terakhir -->
                <section class="lg:col-span-2">
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 class="text-lg font-bold text-stone-900 dark:text-white">{{ __('Transaksi terakhir') }}</h2>
                        <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-clay-600 dark:text-clay-300 hover:underline">{{ __('Lihat semua') }}</a>
                    </div>

                    @if ($recentTransactions->isEmpty())
                        <p class="mt-3 text-sm text-stone-600 dark:text-stone-400">{{ __('Belum ada transaksi. Yuk catat pengeluaran pertama!') }}</p>
                    @else
                        <ul class="mt-2 divide-y divide-stone-200 dark:divide-stone-800">
                            @foreach ($recentTransactions as $trx)
                                <li class="flex items-center justify-between gap-4 py-3">
                                    <x-transaction-summary :trx="$trx" :date="true" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </div>

    @if ($totalExpense > 0)
        @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.4/dist/chart.umd.min.js" integrity="sha384-QNblkbyxBIEDBeWMlGbRmPym07awAt0w3j/IL6gBfgQ85NJYarUUYonyyUpT8zPS" crossorigin="anonymous"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    // Berupa fungsi, supaya warnanya dihitung ulang saat tema diganti
                    const isDark = () => document.documentElement.classList.contains('dark');
                    const textColor = () => isDark() ? '#D6D3D1' : '#57534E';
                    const font = { family: 'Plus Jakarta Sans, sans-serif', size: 11 };
                    const rupiah = value => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                    const spending = @js($spendingByDay);

                    const chart = new Chart(document.getElementById('spendingChart'), {
                        type: 'line',
                        data: {
                            labels: spending.map((_, index) => index + 1),
                            datasets: [
                                {
                                    label: @js(__('Pengeluaran')),
                                    data: spending,
                                    borderColor: () => isDark() ? '#E08863' : '#CC6B45',
                                    borderWidth: 2.5,
                                    stepped: true,
                                    pointRadius: 0,
                                    pointHoverRadius: 4,
                                },
                                @if ($isCurrentMonth)
                                {
                                    label: @js(__('Limit')),
                                    data: spending.map(() => {{ $budgetLimit }}),
                                    borderColor: () => isDark() ? '#A8A29E' : '#78716C',
                                    borderWidth: 1.5,
                                    borderDash: [5, 5],
                                    pointRadius: 0,
                                    pointHoverRadius: 0,
                                },
                                @endif
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { display: false },
                                tooltip: { callbacks: { label: context => context.dataset.label + ': ' + rupiah(context.raw) } },
                            },
                            scales: {
                                x: { grid: { display: false }, border: { display: false }, ticks: { color: textColor, font, maxTicksLimit: 8, maxRotation: 0 } },
                                y: {
                                    beginAtZero: true,
                                    border: { display: false },
                                    grid: { color: () => isDark() ? '#292524' : '#EEE7DE' },
                                    ticks: {
                                        color: textColor,
                                        font,
                                        maxTicksLimit: 5,
                                        callback: value => value >= 1000000 ? (value / 1000000) + 'jt' : (value >= 1000 ? (value / 1000) + 'rb' : value),
                                    },
                                },
                            },
                        },
                    });

                    new MutationObserver(() => chart.update('none'))
                        .observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
                });
            </script>
        @endpush
    @endif

    @push('scripts')
        <script>
            (function () {
                const button = document.getElementById('share-pdf');
                let file = null;

                function download() {
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(file);
                    link.download = file.name;
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
                }

                button.addEventListener('click', async () => {
                    button.disabled = true;
                    try {
                        if (! file) {
                            const response = await fetch(button.dataset.url);
                            if (! response.ok || ! response.headers.get('Content-Type')?.includes('pdf')) throw new Error('PDF');
                            file = new File([await response.blob()], button.dataset.name, { type: 'application/pdf' });
                        }

                        // Browser yang tidak bisa membagikan file langsung men-download PDF-nya
                        if (navigator.canShare?.({ files: [file] })) {
                            await navigator.share({ files: [file] });
                        } else {
                            download();
                        }
                    } catch (error) {
                        if (error.name === 'AbortError') return; // user menutup menu bagikan
                        if (error.name === 'NotAllowedError' && file) {
                            // PDF terlalu lama dibuat, jadi browser minta ditekan lagi
                            showToast(@js(__('PDF sudah siap. Tekan Bagikan PDF sekali lagi.')));
                        } else {
                            showToast(@js(__('Gagal menyiapkan PDF. Coba lagi.')), 'error');
                        }
                    } finally {
                        button.disabled = false;
                    }
                });
            })();
        </script>
    @endpush
</x-app-layout>
