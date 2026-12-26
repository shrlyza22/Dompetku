<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Dompetku') }} — {{ __('Atur Duitmu, Tetap Aesthetic') }}</title>
        <x-head-meta :title="'Dompetku — ' . __('Atur Duitmu, Tetap Aesthetic')" />

        <!-- Apply dark mode class before first paint to avoid flash / mismatched theming -->
        <script>
            (function () {
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored ? stored === 'dark' : prefersDark) {
                    document.documentElement.classList.add('dark');
                }
            })();
            function toggleTheme() {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            }
        </script>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

    </head>
    <body class="antialiased text-stone-800 dark:text-stone-100">
        <div class="min-h-screen bg-sand-50 dark:bg-stone-950 transition-colors duration-300">

            <!-- Top bar -->
            <header class="max-w-6xl 2xl:max-w-7xl mx-auto px-6 py-6 flex items-center justify-between">
                <a href="/" class="flex items-center gap-2">
                    <span class="flex items-center justify-center w-10 h-10 rounded-2xl bg-clay-600 text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 015.5 5h11A2.5 2.5 0 0119 7.5v9a2.5 2.5 0 01-2.5 2.5h-11A2.5 2.5 0 013 16.5v-9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a1.25 1.25 0 100-2.5 1.25 1.25 0 000 2.5z"/>
                        </svg>
                    </span>
                    <span class="font-extrabold text-lg tracking-tight">Dompetku</span>
                </a>

                <nav class="flex items-center gap-1.5 sm:gap-3">
                    <x-lang-switch />
                    <x-theme-toggle />
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ url('/dashboard') }}"
                               class="rounded-full bg-clay-600 px-5 py-2 text-sm font-bold text-white hover:bg-clay-700 transition">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="rounded-full px-4 py-2 text-sm font-semibold text-stone-600 dark:text-stone-300 hover:bg-clay-50 dark:hover:bg-stone-800 transition">
                                {{ __('Log in') }}
                            </a>
                            @if (Route::has('register'))
                                {{-- Di HP cukup tombol "Mulai Sekarang" di bawahnya --}}
                                <a href="{{ route('register') }}"
                                   class="hidden sm:inline-block rounded-full bg-clay-600 px-5 py-2 text-sm font-bold text-white hover:bg-clay-700 transition">
                                    {{ __('Daftar Gratis') }}
                                </a>
                            @endif
                        @endauth
                    @endif
                </nav>
            </header>

            <!-- Hero -->
            <main class="max-w-6xl 2xl:max-w-7xl mx-auto px-5 sm:px-6 pt-8 sm:pt-14 pb-20">
                <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-x-8">
                <div class="max-w-2xl">
                    <h1 class="text-4xl sm:text-6xl font-extrabold tracking-tight leading-[1.1] text-stone-900 dark:text-white">
                        {{ __('Atur duitmu,') }} {{ __('tetap') }} aesthetic.
                    </h1>
                    <p class="mt-5 text-lg text-stone-700 dark:text-stone-300">
                        {{ __('Catat pemasukan, pengeluaran, dan dompetmu dalam satu tempat yang enak dilihat. Bebas ribet, bebas boncos.') }}
                    </p>
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="btn-main px-6 py-3">{{ __('Buka Dashboard') }}</a>
                        @else
                            <a href="{{ route('register') }}" class="btn-main px-6 py-3">{{ __('Mulai Sekarang') }}</a>
                            <form method="POST" action="{{ route('demo.start') }}" onsubmit="this.querySelector('button').disabled = true">
                                @csrf
                                <button type="submit" class="btn-quiet px-6 py-3">{{ __('Coba demo') }}</button>
                            </form>
                        @endauth
                    </div>
                    @guest
                        <p class="mt-3 text-sm text-stone-600 dark:text-stone-400">{{ __('Demo langsung terbuka dengan data contoh, tanpa daftar.') }}</p>
                    @endguest
                    @error('email')
                        <p class="mt-3 text-sm font-semibold text-blush-600 dark:text-blush-400">{{ $message }}</p>
                    @enderror
                </div>
                {{-- Kakinya menapak di bingkai tangkapan layar --}}
                <x-maskot class="relative z-10 self-end shrink-0 w-36 lg:w-72 h-auto mt-2 -mb-[57px] lg:-mb-[67px] lg:mr-10" />
                </div>

                <!-- Tangkapan layar asli dari akun demo. loading="lazy" supaya gambar tema lain tidak ikut diunduh -->
                <div class="mt-12 max-w-xs sm:max-w-none mx-auto overflow-hidden rounded-2xl border border-stone-300 dark:border-stone-700">
                    @foreach (['terang' => 'dark:hidden', 'gelap' => 'hidden dark:block'] as $theme => $visibility)
                        <picture class="{{ $visibility }}">
                            <source media="(max-width: 639px)" srcset="{{ asset("images/dashboard-hp-$theme.webp") }}" width="750" height="1400">
                            <img src="{{ asset("images/dashboard-$theme.webp") }}" width="1600" height="1200" loading="lazy"
                                 alt="{{ __('Dashboard Dompetku dengan saldo, sisa anggaran, dan pengeluaran per kategori') }}" class="block w-full h-auto">
                        </picture>
                    @endforeach
                </div>

                <!-- Potongan tampilan asli, memakai komponen yang sama dengan aplikasinya -->
                @php
                    $category = fn ($name, $color) => new \App\Models\Category(['name' => __($name), 'color' => $color]);
                    $wallet = fn ($name) => new \App\Models\Wallet(['name' => $name]);
                    $sample = fn ($type, $title, $amount, $category, $from, $to = null) => (new \App\Models\Transaction(['type' => $type, 'title' => __($title), 'amount' => $amount, 'date' => today()]))
                        ->setRelation('category', $category)->setRelation('wallet', $from)->setRelation('targetWallet', $to);
                    $samples = [
                        $sample('expense', 'Nasi padang', 24000, $category('Makanan & Minuman', '#CC6B45'), $wallet('GoPay')),
                        $sample('expense', 'Ojek online', 15000, $category('Transportasi', '#4F7C82'), $wallet('GoPay')),
                        $sample('transfer', 'Top up GoPay', 200000, null, $wallet('BCA'), $wallet('GoPay')),
                        $sample('income', 'Proyek freelance', 850000, $category('Bonus', '#D19A3F'), $wallet('BCA')),
                    ];
                    $bars = collect([
                        ['name' => __('Makanan & Minuman'), 'total' => 742000, 'color' => '#CC6B45'],
                        ['name' => __('Belanja'), 'total' => 615000, 'color' => '#C85B6D'],
                        ['name' => __('Transportasi'), 'total' => 189000, 'color' => '#4F7C82'],
                        ['name' => __('Hiburan'), 'total' => 54000, 'color' => '#7F9457'],
                    ]);
                @endphp

                <div class="mt-20 space-y-16">
                    <section class="grid grid-cols-1 lg:grid-cols-5 gap-x-12 gap-y-5 items-start">
                        <div class="lg:col-span-2">
                            <h2 class="text-2xl font-bold text-stone-900 dark:text-white">{{ __('Catat Transaksi') }}</h2>
                            <p class="mt-2 text-stone-700 dark:text-stone-300">{{ __('Simpan tiap pemasukan dan pengeluaran, lengkap dengan kategori dan catatan.') }}</p>
                        </div>
                        <div class="lg:col-span-3 panel px-5 py-4">
                            <div class="flex items-baseline justify-between gap-4 pb-2 border-b border-stone-300 dark:border-stone-700">
                                <p class="font-bold text-stone-900 dark:text-white">{{ __('Hari ini') }}</p>
                                <p class="text-sm tabular-nums text-stone-600 dark:text-stone-400">{{ __('Keluar') }} Rp 39.000</p>
                            </div>
                            <ul class="divide-y divide-stone-200 dark:divide-stone-800">
                                @foreach ($samples as $trx)
                                    <li class="flex items-center justify-between gap-4 py-3"><x-transaction-summary :trx="$trx" /></li>
                                @endforeach
                            </ul>
                        </div>
                    </section>

                    <section class="grid grid-cols-1 lg:grid-cols-5 gap-x-12 gap-y-5 items-start">
                        <div class="lg:col-span-2">
                            <h2 class="text-2xl font-bold text-stone-900 dark:text-white">{{ __('Lihat Insight') }}</h2>
                            <p class="mt-2 text-stone-700 dark:text-stone-300">{{ __('Grafik arus kas dan rincian kategori biar makin ngerti kemana perginya duit.') }}</p>
                        </div>
                        <div class="lg:col-span-3 panel p-5">
                            <p class="font-bold text-stone-900 dark:text-white">{{ __('Paling boncos di mana?') }}</p>
                            <x-category-bars :items="$bars" class="mt-4" />
                        </div>
                    </section>

                    <section class="grid grid-cols-1 lg:grid-cols-5 gap-x-12 gap-y-5 items-start">
                        <div class="lg:col-span-2">
                            <h2 class="text-2xl font-bold text-stone-900 dark:text-white">{{ __('Kelola Dompet') }}</h2>
                            <p class="mt-2 text-stone-700 dark:text-stone-300">{{ __('Pisahkan tabungan, jajan harian, dan e-wallet biar ga kecampur.') }}</p>
                        </div>
                        <ul class="lg:col-span-3 panel px-5 py-1 divide-y divide-stone-200 dark:divide-stone-800">
                            @foreach (['BCA' => 8240000, 'GoPay' => 312000, __('Tunai') => 185000] as $name => $balance)
                                <li class="flex items-baseline justify-between gap-4 py-3.5">
                                    <span class="font-semibold text-stone-900 dark:text-white">{{ $name }}</span>
                                    <span class="font-bold tabular-nums whitespace-nowrap text-stone-900 dark:text-white">Rp {{ number_format($balance, 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>

                    <section class="grid grid-cols-1 lg:grid-cols-5 gap-x-12 gap-y-5 items-start">
                        <div class="lg:col-span-2">
                            <h2 class="text-2xl font-bold text-stone-900 dark:text-white">{{ __('Kenalan sama Kocek') }}</h2>
                            <p class="mt-2 text-stone-700 dark:text-stone-300">{{ __('Dia tinggal di dashboard kamu. Pasang limit anggaran bulanan, dan ekspresinya berubah mengikuti sisa anggaranmu.') }}</p>
                        </div>
                        <ul class="lg:col-span-3 grid grid-cols-3 gap-3 sm:gap-6">
                            @foreach (['senang' => __('Masih aman'), 'cemas' => __('Mendekati limit'), 'boncos' => __('Boncos')] as $mood => $caption)
                                <li class="text-center">
                                    <x-maskot :mood="$mood" class="w-full h-auto" />
                                    <p class="mt-2 text-sm font-semibold text-stone-800 dark:text-stone-200">{{ $caption }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
                <p class="mt-6 text-sm text-stone-600 dark:text-stone-400">{{ __('Semua angka di halaman ini adalah data contoh.') }}</p>
            </main>

            <footer class="text-center text-xs text-stone-400 dark:text-stone-500 pb-8">
                &copy; {{ date('Y') }} Dompetku. {{ __('Dibuat dengan Laravel.') }}
            </footer>
        </div>
    </body>
</html>
