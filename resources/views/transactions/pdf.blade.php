@php
    $rupiah = fn ($amount) => \App\Services\PeriodReport::rupiah((float) $amount);
    // Font PDF tidak punya emoji, jadi dibuang supaya tidak muncul sebagai tanda tanya
    $plain = fn ($text) => trim(preg_replace('/[\p{So}\x{FE0F}\x{200D}\x{1F3FB}-\x{1F3FF}]/u', '', (string) $text));
    $logo = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="11" fill="#CC6B45"/><rect x="9" y="12" width="22" height="17" rx="4" fill="none" stroke="#FFFFFF" stroke-width="2.4"/><circle cx="25" cy="20.5" r="2.2" fill="#FFFFFF"/></svg>');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Laporan Keuangan') }}{{ $period ? ', '.$period : '' }}</title>
    <style>
        @page { margin: 42px 46px 58px; }
        body { font-family: Helvetica, sans-serif; font-size: 10px; line-height: 1.35; color: #44403C; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 0; vertical-align: middle; text-align: left; }
        .right { text-align: right; }
        .muted { color: #857D77; }
        .income { color: #55663A; }
        .expense { color: #A84457; }
        .label { font-size: 9px; color: #857D77; }

        .brand { font-size: 14px; font-weight: bold; color: #292524; }
        h1 { font-size: 25px; line-height: 1.15; color: #292524; margin: 26px 0 3px; }
        h2 { font-size: 12.5px; color: #292524; margin: 26px 0 9px; }

        .summary { background: #FBF4EA; border-radius: 12px; padding: 18px 20px; margin-top: 20px; }
        .net { font-size: 27px; line-height: 1.2; font-weight: bold; color: #292524; }
        .amount { font-size: 15px; font-weight: bold; }

        .track { background: #F3EEE8; border-radius: 4px; height: 8px; }
        .fill { border-radius: 4px; height: 8px; }
        .categories td { padding: 4.5px 0; }

        .keep { page-break-inside: avoid; }
        .transactions { table-layout: fixed; }
        .transactions td { padding: 5.5px 0; border-bottom: 0.6px solid #EFE9E2; vertical-align: top; }
        .transactions tr { page-break-inside: avoid; }
        .transactions .day td { padding: 13px 0 5px; border-bottom: 1px solid #DDD3C8; font-weight: bold; color: #292524; }
        .title { font-size: 10.5px; color: #292524; }
        .note { font-size: 9px; color: #857D77; margin-top: 1px; }

        .empty { border: 1px dashed #DDC9BC; border-radius: 12px; padding: 38px 20px; margin-top: 22px; text-align: center; }
        .empty strong { display: block; font-size: 13px; color: #292524; margin-bottom: 4px; }

        .footer { position: fixed; bottom: -34px; left: 0; right: 0; font-size: 8.5px; color: #857D77; }
        .page:after { content: counter(page); }
    </style>
</head>
<body>
    <div class="footer">
        <table><tr>
            <td>{{ __('Dicetak pada:') }} {{ $printedAt->translatedFormat('d M Y, H:i') }} {{ $printedAt->format('T') }}</td>
            <td class="right">{{ __('Halaman') }} <span class="page"></span></td>
        </tr></table>
    </div>

    <table><tr>
        <td style="width: 34px;"><img src="{{ $logo }}" width="26" height="26" alt=""></td>
        <td class="brand">Dompetku</td>
        <td class="right muted">{{ $plain($user->name) }}</td>
    </tr></table>

    <h1>{{ __('Laporan Keuangan') }}</h1>
    @if ($period)
        <div style="font-size: 13px;" class="muted">{{ $period }}</div>
    @endif

    <div class="summary">
        <table><tr>
            <td style="width: 46%; vertical-align: bottom;">
                <div class="label">{{ __('Sisa') }}</div>
                <div class="net {{ $netBalance < 0 ? 'expense' : '' }}">{{ $rupiah($netBalance) }}</div>
            </td>
            <td style="width: 27%; vertical-align: bottom;">
                <div class="label">{{ __('Pemasukan') }}</div>
                <div class="amount income">{{ $rupiah($totalIncome) }}</div>
            </td>
            <td style="width: 27%; vertical-align: bottom;">
                <div class="label">{{ __('Pengeluaran') }}</div>
                <div class="amount expense">{{ $rupiah($totalExpense) }}</div>
            </td>
        </tr></table>

        @if ($totalIncome > 0 && $totalExpense > 0)
            @php $spent = $totalExpense / $totalIncome * 100; @endphp
            <div style="background: #DFE4CF; border-radius: 4px; height: 8px; margin-top: 15px;">
                <div class="fill" style="width: {{ round(min($spent, 100), 1) }}%; background: #C85B6D;"></div>
            </div>
            <div class="label" style="margin-top: 5px;">{{ __(':percent% dari pemasukan sudah terpakai', ['percent' => round($spent)]) }}</div>
        @endif
    </div>

    @if ($categories->isNotEmpty())
        <h2>{{ __('Pengeluaran per kategori') }}</h2>
        <table class="categories">
            @foreach ($categories as $category)
                <tr>
                    <td style="width: 30%; padding-right: 12px;">{{ $plain($category['name']) }}</td>
                    <td>
                        <div class="track"><div class="fill" style="width: {{ max(1.5, round($category['percent'], 1)) }}%; background: {{ $category['color'] }};"></div></div>
                    </td>
                    <td class="right muted" style="width: 9%;">{{ $category['percent'] < 1 ? '<1' : round($category['percent']) }}%</td>
                    <td class="right" style="width: 21%; color: #292524;">{{ $rupiah($category['total']) }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($count === 0)
        <div class="empty">
            <strong>{{ __('Belum ada transaksi di periode ini') }}</strong>
            <span class="muted">{{ __('Catat pemasukan atau pengeluaran di Dompetku, lalu buat laporannya lagi.') }}</span>
        </div>
    @else
        <h2 style="margin-bottom: 0;">{{ __('Transaksi') }} <span class="muted" style="font-weight: normal;">({{ $count }})</span></h2>
        @foreach ($days as $transactions)
            {{-- Judul tanggal selalu satu halaman dengan transaksi pertamanya --}}
            <table class="transactions keep">
                <tr class="day"><td style="width: 50%;">{{ $transactions->first()->date->translatedFormat('l, j F Y') }}</td><td style="width: 28%;"></td><td style="width: 22%;"></td></tr>
                @foreach ($transactions as $trx)
                    @if ($loop->index === 1)
                        </table><table class="transactions">
                    @endif
                    <tr>
                        <td style="width: 50%; padding-right: 14px;">
                            <div class="title">{{ $plain($trx->title) ?: '-' }}</div>
                            @if ($trx->description)
                                <div class="note">{{ $plain($trx->description) }}</div>
                            @endif
                        </td>
                        <td style="width: 28%; padding-right: 14px;">
                            @if ($trx->type === 'transfer')
                                Transfer
                                <div class="note">{{ $plain($trx->wallet->name ?? __('Tanpa Dompet')) }} &rsaquo; {{ $plain($trx->targetWallet->name ?? __('Tanpa Dompet')) }}</div>
                            @else
                                {{ $plain($trx->category->name ?? __('Tanpa Kategori')) }}
                                <div class="note">{{ $plain($trx->wallet->name ?? __('Tanpa Dompet')) }}</div>
                            @endif
                        </td>
                        <td class="right {{ ['income' => 'income', 'transfer' => 'muted'][$trx->type] ?? '' }}" style="width: 22%; font-size: 10.5px; font-weight: bold;">
                            {{ ['income' => '+', 'expense' => '-'][$trx->type] ?? '' }}{{ $rupiah($trx->amount) }}
                        </td>
                    </tr>
                @endforeach
            </table>
        @endforeach
    @endif
</body>
</html>
