@props(['items'])

{{-- $items: kumpulan ['name', 'total', 'color'] --}}
@php $max = $items->max('total') ?: 1; @endphp

<ul {{ $attributes->merge(['class' => 'space-y-3.5']) }}>
    @foreach ($items->sortByDesc('total') as $item)
        <li>
            <div class="flex items-baseline justify-between gap-4 text-sm">
                <span class="min-w-0 break-words text-stone-800 dark:text-stone-200">{{ $item['name'] }}</span>
                <span class="tabular-nums whitespace-nowrap font-semibold text-stone-900 dark:text-white">Rp {{ number_format($item['total'], 0, ',', '.') }}</span>
            </div>
            <div class="mt-1.5 h-2 rounded-full bg-stone-100 dark:bg-stone-800">
                <div class="h-2 rounded-full" style="width: {{ max(1, round($item['total'] / $max * 100, 1)) }}%; background-color: {{ $item['color'] }}"></div>
            </div>
        </li>
    @endforeach
</ul>
