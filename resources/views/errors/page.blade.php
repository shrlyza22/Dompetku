{{-- Sengaja berdiri sendiri: tidak memakai Vite, database, atau session, supaya tetap tampil saat aplikasinya bermasalah --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Dompetku</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script>
        try {
            const stored = localStorage.getItem('theme');
            if (stored ? stored === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.classList.add('dark');
        } catch (error) {}
    </script>
    <style>
        :root { --bg: #FBF4EA; --text: #292524; --muted: #6B625C; --code: #AD5636; }
        .dark { --bg: #1C1714; --text: #FAFAF9; --muted: #B5ABA4; --code: #EDAD8F; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 32px 24px; background: var(--bg); color: var(--text); font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        main { max-width: 440px; text-align: center; }
        /* Maskotnya memakai kelas Tailwind, yang tidak dimuat di sini */
        .maskot { width: 200px; height: auto; }
        .maskot > ellipse:first-child { fill: rgb(120 113 108 / .2); }
        .maskot > g:first-of-type { stroke: #6E3722; }
        .dark .maskot > g:first-of-type { stroke: #EDAD8F; }
        .maskot [class*='stroke-stone'] { stroke: #A8A29E; }
        .code { margin: 24px 0 0; font-weight: 700; color: var(--code); }
        h1 { margin: 6px 0 10px; font-size: 1.9rem; line-height: 1.2; text-wrap: balance; }
        p { margin: 0; line-height: 1.6; color: var(--muted); }
        a { display: inline-block; margin-top: 28px; padding: 12px 24px; border-radius: 999px; background: #AD5636; color: #fff; font-weight: 700; font-size: .9rem; text-decoration: none; }
        a:hover { background: #8B452C; }
        a:focus-visible { outline: 3px solid var(--code); outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <x-maskot :mood="trim($__env->yieldContent('code')) === '503' ? 'tidur' : 'boncos'" />
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">{{ __('Kembali ke halaman utama') }}</a>
    </main>
</body>
</html>
