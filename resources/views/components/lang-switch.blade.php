@php $target = app()->getLocale() === 'id' ? 'en' : 'id'; @endphp

<a href="{{ route('set-locale', $target) }}" title="{{ __('Ganti bahasa') }}" aria-label="{{ __('Ganti bahasa') }}"
   {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap px-3 py-1.5 rounded-full text-xs font-extrabold text-stone-600 dark:text-stone-300 bg-clay-50/70 dark:bg-stone-800/70 hover:bg-clay-100 dark:hover:bg-stone-700 transition']) }}>
    🌐 {{ strtoupper(app()->getLocale()) }}
</a>
