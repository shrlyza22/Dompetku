<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Dompetku') }}</title>
        <x-head-meta />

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

        <!-- Fonts: Plus Jakarta Sans (consistent with the app) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-10 sm:pt-0 px-4 bg-sand-50 dark:bg-stone-950 transition-colors duration-300">
            <div class="w-full sm:max-w-md flex items-center justify-between px-1">
                <a href="/" class="flex items-center gap-2">
                    <span class="flex items-center justify-center w-12 h-12 rounded-2xl bg-clay-600 text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 015.5 5h11A2.5 2.5 0 0119 7.5v9a2.5 2.5 0 01-2.5 2.5h-11A2.5 2.5 0 013 16.5v-9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a1.25 1.25 0 100-2.5 1.25 1.25 0 000 2.5z"/>
                        </svg>
                    </span>
                    <span class="font-extrabold text-xl text-stone-800 dark:text-stone-100 tracking-tight">Dompetku</span>
                </a>
                <div class="flex items-center gap-2">
                    <x-lang-switch />
                    <x-theme-toggle />
                </div>
            </div>

            {{-- Berdiri di tepi atas kotak form --}}
            <x-maskot class="relative z-10 w-28 h-auto mt-4 -mb-8" />
            <div class="w-full sm:max-w-md mt-6 px-6 py-6 panel">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
