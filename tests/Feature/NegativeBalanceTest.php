<?php

use App\Models\User;
use App\Services\NegativeBalance;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->wallet = fn (string $name, int $opening = 0) => $this->user->wallets()->create(['name' => $name, 'opening_balance' => $opening]);
    $this->trx = fn (array $data) => $data + ['type' => 'expense', 'title' => 'Kopi', 'amount' => 100, 'date' => '2026-12-01'];
    $this->balance = fn ($wallet) => $this->user->wallets()->withTotals()->find($wallet->id)->balance();
});

test('opening balance counts toward the total but not as income', function () {
    $this->post('/wallets', ['name' => 'BCA', 'opening_balance' => '500000'])->assertSessionHasNoErrors();
    $this->post('/wallets', ['name' => 'Tunai', 'opening_balance' => ''])->assertSessionHasNoErrors();
    $this->post('/wallets', ['name' => 'Salah', 'opening_balance' => '-1'])->assertSessionHasErrors('opening_balance');

    expect($this->user->wallets()->withTotals()->get()->map->balance()->all())->toBe([500000.0, 0.0]);

    $dashboard = $this->get('/dashboard')->assertOk();
    expect((float) $dashboard->viewData('netBalance'))->toBe(500000.0)
        ->and((float) $dashboard->viewData('totalIncome'))->toBe(0.0);
});

test('the current balance of a wallet can be corrected without changing income or expenses', function () {
    $wallet = ($this->wallet)('BCA');
    $this->user->transactions()->create(($this->trx)(['wallet_id' => $wallet->id, 'amount' => 60]));
    $edit = fn (array $data) => $this->from('/wallets')->put("/wallets/$wallet->id", ['editing_id' => $wallet->id, 'wallet_name' => 'Mandiri'] + $data);

    // Dompet yang minus tetap bisa diganti namanya
    $edit(['wallet_balance' => '-60', 'wallet_balance_before' => '-60'])->assertSessionHasNoErrors();
    expect(($this->balance)($wallet))->toBe(-60.0);

    $edit(['wallet_balance' => '100', 'wallet_balance_before' => '-60'])->assertSessionHasNoErrors();
    expect(($this->balance)($wallet))->toBe(100.0)->and($this->user->totalBalance())->toBe(100.0);

    $edit(['wallet_balance' => '0', 'wallet_balance_before' => '100'])->assertSessionHasNoErrors();
    expect(($this->balance)($wallet))->toBe(0.0)->and($this->user->transactions()->count())->toBe(1);

    $edit(['wallet_balance' => '-5', 'wallet_balance_before' => '0'])->assertSessionHasErrors('wallet_balance');
    $this->get('/wallets')->assertSee('{ editing: true }', false);
});

test('renaming a wallet does not undo a transaction that came in meanwhile', function () {
    $wallet = ($this->wallet)('BCA', 100);
    $this->user->transactions()->create(($this->trx)(['wallet_id' => $wallet->id, 'amount' => 30]));

    $this->put("/wallets/$wallet->id", ['wallet_name' => 'Mandiri', 'wallet_balance' => '100', 'wallet_balance_before' => '100']);
    expect(($this->balance)($wallet))->toBe(70.0);
});

test('deleting an income warns when the wallet would become negative', function () {
    $wallet = ($this->wallet)('BCA');
    $income = $this->user->transactions()->create(($this->trx)(['wallet_id' => $wallet->id, 'type' => 'income', 'amount' => 1000]));
    $expense = $this->user->transactions()->create(($this->trx)(['wallet_id' => $wallet->id, 'amount' => 800]));
    $wallets = $this->user->wallets()->withTotals()->get();

    expect(NegativeBalance::causedByDeleting($income, $wallets)['balance'])->toBe(-800.0)
        ->and(NegativeBalance::causedByDeleting($expense, $wallets))->toBeNull();
    $this->get('/transactions')->assertOk()->assertSee('minus Rp 800');
});

test('future transactions count only once their date arrives', function () {
    $wallet = ($this->wallet)('BCA', 100);
    $tomorrow = ($this->trx)(['wallet_id' => $wallet->id, 'amount' => 500, 'date' => today()->addDay()->toDateString()]);

    $this->post('/transactions', $tomorrow)->assertSessionHasNoErrors();
    $this->post('/transactions', ['wallet_id' => null, 'type' => 'income', 'amount' => 900] + $tomorrow)->assertSessionHasNoErrors();
    expect(($this->balance)($wallet))->toBe(100.0)->and($this->user->totalBalance())->toBe(100.0);
    $this->get('/transactions')->assertSee(__('Belum dihitung ke saldo'));
    expect((float) $this->get('/wallets')->viewData('unassigned')['balance'])->toBe(0.0);

    $this->travel(1)->days();
    expect(($this->balance)($wallet))->toBe(-400.0)->and($this->user->totalBalance())->toBe(500.0);
    expect((float) $this->get('/wallets')->viewData('unassigned')['balance'])->toBe(900.0);
    $this->get('/transactions')->assertDontSee(__('Belum dihitung ke saldo'));
});

test('an expense that makes a wallet negative is saved only after confirming', function () {
    $wallet = ($this->wallet)('Test', 1000);
    $expense = ($this->trx)(['wallet_id' => $wallet->id, 'amount' => 60999]);

    $this->from('/transactions')->post('/transactions', $expense)->assertRedirect('/transactions')->assertSessionHasErrors('confirm_negative');
    expect($this->user->transactions()->count())->toBe(0);
    $this->get('/transactions')->assertSee('Rp 59.999')->assertSee(__('Tetap Simpan'));

    $key = "$wallet->id:-59999.00";
    // Persetujuan untuk jumlah lama tidak berlaku untuk jumlah baru
    $this->post('/transactions', ['amount' => 90000, 'confirm_negative' => $key] + $expense)->assertSessionHasErrors('confirm_negative');
    $this->post('/transactions', ['confirm_negative' => $key] + $expense)->assertSessionHasNoErrors();
    expect(($this->balance)($wallet))->toBe(-59999.0);
});

test('no warning when the balance is enough or there is no wallet', function () {
    $wallet = ($this->wallet)('BCA', 100);

    $this->post('/transactions', ($this->trx)(['wallet_id' => $wallet->id]))->assertSessionHasNoErrors();
    $this->post('/transactions', ($this->trx)(['wallet_id' => null]))->assertSessionHasNoErrors();
    $this->post('/transactions', ($this->trx)(['wallet_id' => $wallet->id, 'type' => 'income']))->assertSessionHasNoErrors();
    expect($this->user->transactions()->count())->toBe(3);
});

test('transfers warn about the source wallet only', function () {
    [$from, $to] = [($this->wallet)('BCA', 50), ($this->wallet)('GoPay', -500)];
    $transfer = ['type' => 'transfer', 'wallet_id' => $from->id, 'target_wallet_id' => $to->id];

    $this->post('/transactions', ($this->trx)(['amount' => 50] + $transfer))->assertSessionHasNoErrors();
    $this->post('/transactions', ($this->trx)($transfer))->assertSessionHasErrors('confirm_negative');
});

test('editing warns only when the edit lowers a balance below zero', function () {
    $wallet = ($this->wallet)('BCA');
    $data = ($this->trx)(['wallet_id' => $wallet->id]);
    $trx = $this->user->transactions()->create($data);

    $this->put("/transactions/$trx->id", ['title' => 'Teh'] + $data)->assertSessionHasNoErrors();
    $this->put("/transactions/$trx->id", ['amount' => 80] + $data)->assertSessionHasNoErrors();
    $this->put("/transactions/$trx->id", ['amount' => 90] + $data)->assertSessionHasErrors('confirm_negative');
    expect(($this->balance)($wallet))->toBe(-80.0);
});

test('csv import saves everything and mentions negative wallets', function () {
    ($this->wallet)('BCA', 1000);
    $csv = "Tanggal,Judul,Tipe,Dompet,Kategori,Jumlah,Catatan\n2026-12-01,Kopi,Pengeluaran,BCA,,900,\n2026-12-01,Teh,Pengeluaran,Tunai,,2500,\n";

    $this->post('/transactions/import', ['csv_file' => UploadedFile::fake()->createWithContent('a.csv', $csv)])
        ->assertSessionHas('success', fn ($text) => str_contains($text, 'Tunai') && str_contains($text, 'Rp 2.500') && ! str_contains($text, 'BCA'));
    expect($this->user->transactions()->count())->toBe(2);
});
