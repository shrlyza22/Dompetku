<?php

use App\Models\User;
use App\Services\PeriodReport;
use App\Services\TransactionPdf;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('the report summarises only the selected period', function () {
    foreach (['Makan & Minum' => 45000, 'Tagihan' => 650000, 'Transport' => 150000, 'Hiburan' => 1000] as $name => $amount) {
        $category = $this->user->categories()->create(['name' => $name, 'type' => 'expense', 'color' => '#112233']);
        $this->user->transactions()->create(['type' => 'expense', 'title' => 'x', 'amount' => $amount, 'date' => '2026-11-30', 'category_id' => $category->id]);
    }
    $this->user->transactions()->create(['type' => 'income', 'title' => 'x', 'amount' => 800000, 'date' => '2026-11-01']);
    $this->user->transactions()->create(['type' => 'transfer', 'title' => 'x', 'amount' => 777, 'date' => '2026-11-05']);
    $this->user->transactions()->create(['type' => 'income', 'title' => 'x', 'amount' => 999, 'date' => '2026-12-01']);
    User::factory()->create()->transactions()->create(['type' => 'income', 'title' => 'x', 'amount' => 5, 'date' => '2026-11-01']);

    app()->setLocale('id');
    $month = CarbonImmutable::create(2026, 11);
    $text = PeriodReport::for($this->user, $month->startOfMonth(), $month->endOfMonth())->toTelegram('November 2026');

    expect($text)->toBe(implode("\n", [
        '📊 <b>Laporan Dompetku, November 2026</b>',
        'Pemasukan: Rp 800.000',
        'Pengeluaran: Rp 846.000',
        'Sisa: -Rp 46.000',
        '',
        '<b>Paling boros:</b>',
        '1. Tagihan: Rp 650.000',
        '2. Transport: Rp 150.000',
        '3. Makan &amp; Minum: Rp 45.000',
    ]));

    $response = $this->get('/dashboard?month=11&year=2026')->assertOk();
    expect($response->viewData('totalExpense'))->toBe(846000.0);
    expect($response->viewData('reportPdfUrl'))->toContain('start_date=2026-11-01&end_date=2026-11-30');
});

test('the pdf export survives an invalid period', function () {
    $this->get('/transactions/export/pdf?start_date=2026-11-01&end_date=2026-11-30')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get('/transactions/export/pdf?start_date=ngawur&end_date=ngawur')->assertOk();
});

test('the pdf shows the period, local print time and grouped categories', function () {
    app()->setLocale('id');
    $this->travelTo('2026-12-25 21:34:00');

    foreach (range(1, 8) as $i) {
        $category = $this->user->categories()->create(['name' => "Kategori $i", 'type' => 'expense', 'color' => '#112233']);
        $this->user->transactions()->create(['type' => 'expense', 'title' => 'Kopi ☕', 'amount' => $i * 100, 'date' => "2026-12-0$i", 'category_id' => $category->id]);
    }

    $data = null;
    View::composer('transactions.pdf', function ($view) use (&$data) { $data = $view->getData(); });

    TransactionPdf::make($this->user, ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
    expect($data['period'])->toBe('Desember 2026')
        ->and($data['printedAt']->format('H:i T'))->toBe('21:34 WIB')
        ->and($data['categories'])->toHaveCount(6)
        ->and($data['categories']->last())->toMatchArray(['name' => 'Lainnya', 'total' => 600.0])
        ->and(round($data['categories']->sum('percent')))->toBe(100.0);

    // Tanpa filter tanggal, periode mengikuti isi transaksinya
    TransactionPdf::make($this->user, []);
    expect($data['period'])->toBe('01 Des 2026 - 08 Des 2026');
});
