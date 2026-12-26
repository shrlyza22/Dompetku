@props(['trx', 'date' => false])

@php
    // Yang kosong dibuang: tanggal, kategori, dompet, catatan
    $details = array_filter([
        $trx->date->isFuture() ? __('Belum dihitung ke saldo') : null,
        $date ? $trx->date->translatedFormat('j M') : null,
        $trx->type === 'transfer' ? null : $trx->category?->name,
        $trx->type === 'transfer'
            ? ($trx->wallet->name ?? __('Tanpa Dompet')).' ➔ '.($trx->targetWallet->name ?? __('Tanpa Dompet'))
            : ($trx->wallet->name ?? __('Tanpa Dompet')),
        $date ? null : $trx->description,
    ]);
    $sign = ['income' => '+', 'transfer' => '⇄'][$trx->type] ?? '-';
    $color = $trx->type === 'income' ? 'text-sage-700 dark:text-sage-300' : ($trx->type === 'transfer' ? 'text-stone-500 dark:text-stone-400' : 'text-stone-900 dark:text-white');
@endphp

<div class="flex items-start gap-3 min-w-0 flex-1">
    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $trx->category ? '' : 'bg-stone-300 dark:bg-stone-600' }}" @if ($trx->category) style="background-color: {{ $trx->category->color }}" @endif></span>
    <div class="min-w-0">
        <p class="font-semibold text-stone-900 dark:text-white break-words">{{ $trx->title }}</p>
        <p class="text-sm text-stone-600 dark:text-stone-400 truncate">{{ implode(' · ', $details) }}</p>
    </div>
</div>
<p class="min-w-[5.5rem] text-right font-bold tabular-nums whitespace-nowrap {{ $color }}">{{ $sign }} Rp {{ number_format($trx->amount, 0, ',', '.') }}</p>
