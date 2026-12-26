<?php

use App\Models\User;
use App\Services\TransactionCsvImporter;
use Illuminate\Http\UploadedFile;

function importCsv($test, string $rows, string $header = "Tanggal,Judul,Tipe,Dompet,Kategori,Jumlah (Rp),Catatan\n")
{
    return $test->post('/transactions/import', [
        'csv_file' => UploadedFile::fake()->createWithContent('data.csv', $header.$rows),
    ]);
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('csv amounts are read correctly', function (string $input, ?float $expected) {
    expect(TransactionCsvImporter::parseAmount($input))->toBe($expected);
})->with([
    ['50000', 50000.0],
    ['50000.00', 50000.0],
    ['50.000', 50000.0],
    ['1500.5', 1500.5],
    ['Rp 1.500.000', 1500000.0],
    ['Rp. 1.500.000', 1500000.0],
    ['Rp1.500.000,50', 1500000.5],
    ['1,500,000.50', 1500000.5],
    ['1.500.000,-', 1500000.0],
    ['abc', null],
    ['', null],
    ['99999999999999999', null],
]);

test('csv dates are read correctly', function (string $input, ?string $expected) {
    expect(TransactionCsvImporter::parseDate($input))->toBe($expected);
})->with([
    ['2026-12-31', '2026-12-31'],
    ['31/12/2026', '2026-12-31'],
    ['1-2-2026', '2026-02-01'],
    ['31/02/2026', null],
    ['kemarin', null],
]);

test('csv import accepts semicolons and ignores empty labels', function () {
    importCsv($this, "31/12/2026;Kopi;Pengeluaran;Tanpa Dompet;Tanpa Kategori;50.000;\n", "Tanggal;Judul;Tipe;Dompet;Kategori;Jumlah;Catatan\n")
        ->assertSessionHas('success');

    $trx = $this->user->transactions()->sole();
    expect($trx->amount)->toBe('50000.00')
        ->and($trx->date->toDateString())->toBe('2026-12-31')
        ->and($this->user->wallets()->count())->toBe(0)
        ->and($this->user->categories()->count())->toBe(0);
});

test('csv import saves nothing when one row is invalid and shows why', function () {
    importCsv($this, "2026-12-01,Baik,Pengeluaran,BCA,Makan,1000,\n2026-13-45,Rusak,Pengeluaran,BCA,Makan,1000,\n")
        ->assertRedirect('/transactions');

    expect($this->user->transactions()->count())->toBe(0)
        ->and($this->user->wallets()->count())->toBe(0);
    $this->get('/transactions')->assertSee('Row 3: invalid date');
});

test('exported csv can be imported again', function () {
    $a = $this->user->wallets()->create(['name' => 'BCA']);
    $b = $this->user->wallets()->create(['name' => 'GoPay']);
    $this->user->transactions()->create(['type' => 'transfer', 'title' => 'Top up', 'amount' => 1500, 'date' => '2026-12-01', 'wallet_id' => $a->id, 'target_wallet_id' => $b->id]);
    $csv = $this->get('/transactions/export/csv')->streamedContent();
    $this->user->transactions()->forceDelete();

    importCsv($this, $csv, '');

    $trx = $this->user->transactions()->sole();
    expect([$trx->type, $trx->amount, $trx->wallet_id, $trx->target_wallet_id])->toBe(['transfer', '1500.00', $a->id, $b->id]);
});

test('multiline input survives a validation error', function () {
    $this->followingRedirects()->from('/transactions')
        ->post('/transactions', ['type' => 'expense', 'title' => 'Uji', 'amount' => '', 'date' => '2026-12-01', 'description' => "baris1\nbaris2"])
        ->assertSee("value = 'baris1\\nbaris2'", false);
});

test('old page urls lead to the transactions page', function () {
    $trx = $this->user->transactions()->create(['type' => 'income', 'title' => 'Gaji', 'amount' => 1, 'date' => '2026-12-01']);
    $other = User::factory()->create()->transactions()->create(['type' => 'income', 'title' => 'Lain', 'amount' => 1, 'date' => '2026-12-01']);

    $this->get('/transactions/create')->assertRedirect('/transactions?create=1');
    $this->get("/transactions/$trx->id")->assertRedirect("/transactions?edit=$trx->id");
    $this->get("/transactions/$trx->id/edit")->assertRedirect("/transactions?edit=$trx->id");
    $this->get("/transactions/$other->id/edit")->assertNotFound();
    expect($this->get("/transactions?edit=$other->id")->assertOk()->viewData('editTransaction'))->toBeNull();
});

test('transactions can be exported as pdf', function () {
    $this->user->transactions()->create(['type' => 'income', 'title' => 'Gaji', 'amount' => 1000, 'date' => '2026-12-01']);

    expect($this->get('/transactions/export/pdf')->assertOk()->getContent())->toStartWith('%PDF');
});

test('filtering by wallet shows only its own transactions', function () {
    $user = \App\Models\User::factory()->create();
    [$bca, $gopay] = [$user->wallets()->create(['name' => 'BCA', 'opening_balance' => 9000]), $user->wallets()->create(['name' => 'GoPay', 'opening_balance' => 9000])];
    // Browser tetap mengirim dompet tujuan walaupun kolomnya disembunyikan
    $data = ['type' => 'expense', 'title' => 'Kopi', 'amount' => 10, 'date' => '2026-12-01', 'wallet_id' => $gopay->id, 'target_wallet_id' => $bca->id];
    $total = fn ($wallet) => $this->get("/transactions?wallet_id=$wallet->id")->viewData('transactions')->total();

    $this->actingAs($user)->post('/transactions', $data)->assertSessionHasNoErrors();
    expect($user->transactions()->first()->target_wallet_id)->toBeNull();

    // Data lama yang terlanjur menyimpan dompet tujuan
    $user->transactions()->create($data);
    expect($total($bca))->toBe(0)->and($total($gopay))->toBe(2);

    $this->post('/transactions', ['type' => 'transfer'] + $data)->assertSessionHasNoErrors();
    expect($total($bca))->toBe(1)->and($total($gopay))->toBe(3);
});
