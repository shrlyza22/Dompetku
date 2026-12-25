@props(['title' => 'Dompetku'])

{{-- Ikon tab dan tampilan saat link dibagikan di WhatsApp, Telegram, dan lainnya --}}
@php $description = __('Catat pemasukan, pengeluaran, dan dompetmu dalam satu tempat yang enak dilihat. Bebas ribet, bebas boncos.'); @endphp
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<meta name="theme-color" content="#CC6B45">
<meta name="description" content="{{ $description }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Dompetku">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('images/og.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
