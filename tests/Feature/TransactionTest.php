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

test('csv import refuses rows it would have to guess', function (string $row, string $message) {
    importCsv($this, "2026-12-01,Baik,Pengeluaran,BCA,,1000,\n$row\n")->assertSessionHas('error', fn ($text) => str_contains($text, "Row 3: $message"));
    expect($this->user->transactions()->count())->toBe(0);
})->with([
    ['2026-12-01,Gaji,Kredit,BCA,,900,', 'unknown type'],
    ['2026-12-01,Gaji,,BCA,,900,', 'unknown type'],
    ['2026-12-01,Gaji,Pemasukan,BCA,,-500,', 'only expenses'],
    ['2026-12-01,Gaji,Pemasukan,BCA,,Rp -500,', 'only expenses'],
    ['2026-12-01,Top up,Transfer,BCA,,200,', 'write both wallets'],
    ['2026-12-01,Top up,Transfer,BCA -> bca,,200,', 'the two wallets must be different'],
]);

test('csv import reuses wallets and matches categories by type', function () {
    $wallet = $this->user->wallets()->create(['name' => 'BCA']);
    $income = $this->user->categories()->create(['name' => 'Bonus', 'type' => 'income', 'color' => '#000000']);

    importCsv($this, "2026-12-01,THR,Masuk,bca,bonus,900,\n2026-12-01,Kado,Keluar,BCA,Bonus,-50,\n")->assertSessionHas('success');

    [$thr, $gift] = $this->user->transactions()->with('category')->orderBy('id')->get()->all();
    expect($this->user->wallets()->count())->toBe(1)
        ->and([$thr->type, $thr->wallet_id, $thr->category_id])->toBe(['income', $wallet->id, $income->id])
        ->and([$gift->type, $gift->amount, $gift->category->type])->toBe(['expense', '50.00', 'expense']);
});

test('csv import keeps the first row when there is no header', function (string $bom) {
    importCsv($this, "2026-12-01,Kopi,Pengeluaran,,,10,\n2026-12-02,Teh,Pengeluaran,,,20,\n", $bom)->assertSessionHas('success');
    expect($this->user->transactions()->orderBy('id')->pluck('title')->all())->toBe(['Kopi', 'Teh']);
})->with(['', "\u{FEFF}"]);

test('importing the same csv twice adds nothing, but new rows still come in', function () {
    $rows = "2026-12-01,Kopi,Pengeluaran,BCA,,10,\n2026-12-01,Kopi,Pengeluaran,BCA,,10,\n2026-12-01,Top up,Transfer,BCA -> GoPay,,5,\n2026-12-01,Parkir,Pengeluaran,,,2,\n";
    importCsv($this, $rows);
    expect($this->user->transactions()->count())->toBe(4);

    importCsv($this, $rows)->assertSessionHas('success', fn ($text) => str_contains($text, 'nothing was added'));
    importCsv($this, $rows."2026-12-01,Kopi,Pengeluaran,BCA,,10,\n")->assertSessionHas('success', fn ($text) => str_contains($text, 'Transactions imported: 1') && str_contains($text, '4 skipped'));
    expect($this->user->transactions()->count())->toBe(5);
});
