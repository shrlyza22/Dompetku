<?php

use App\Models\User;

test('wallet balances still add up to the dashboard after deleting a wallet', function (string $deleted) {
    $user = User::factory()->create();
    $this->actingAs($user);
    $wallets = ['from' => $user->wallets()->create(['name' => 'BCA']), 'to' => $user->wallets()->create(['name' => 'GoPay'])];
    $user->transactions()->create(['type' => 'income', 'title' => 'Gaji', 'amount' => 1000, 'date' => '2026-12-01', 'wallet_id' => $wallets['from']->id]);
    $user->transactions()->create(['type' => 'expense', 'title' => 'Kopi', 'amount' => 50, 'date' => '2026-12-01', 'wallet_id' => $wallets['to']->id]);
    $user->transactions()->create(['type' => 'transfer', 'title' => 'Top up', 'amount' => 400, 'date' => '2026-12-01', 'wallet_id' => $wallets['from']->id, 'target_wallet_id' => $wallets['to']->id]);

    $this->delete("/wallets/{$wallets[$deleted]->id}");

    $page = $this->get('/wallets')->assertOk()->assertSee(__('Tanpa Dompet'));
    $total = $page->viewData('unassigned')['balance'] + $page->viewData('wallets')->sum(
        fn ($w) => $w->total_income + $w->total_transfer_in - $w->total_expense - $w->total_transfer_out
    );

    expect((float) $total)->toBe(950.0)
        ->and((float) $this->get('/dashboard')->viewData('netBalance'))->toBe(950.0);
})->with(['from', 'to']);

test('deleting a used wallet keeps the total, including its opening balance', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $wallet = $user->wallets()->create(['name' => 'BCA', 'opening_balance' => 1000]);
    $user->transactions()->create(['type' => 'expense', 'title' => 'Kopi', 'amount' => 600, 'date' => '2026-12-01', 'wallet_id' => $wallet->id]);

    $this->delete("/wallets/$wallet->id");

    expect((float) $this->get('/wallets')->viewData('unassigned')['balance'])->toBe(400.0)
        ->and($user->fresh()->totalBalance())->toBe(400.0);
});

test('deleting a wallet that was never used removes its opening balance', function () {
    $user = User::factory()->create();
    $wallet = $user->wallets()->create(['name' => 'Salah', 'opening_balance' => 1000]);

    $this->actingAs($user)->delete("/wallets/$wallet->id");
    expect($user->fresh()->totalBalance())->toBe(0.0);
});

test('wallets can be renamed only by their owner', function () {
    $user = \App\Models\User::factory()->create();
    $wallet = $user->wallets()->create(['name' => 'BCA']);

    $this->actingAs($user)->put("/wallets/$wallet->id", ['wallet_name' => 'Mandiri'])->assertRedirect('/wallets');
    expect($wallet->fresh()->name)->toBe('Mandiri');

    $this->followingRedirects()->from('/wallets')->put("/wallets/$wallet->id", ['editing_id' => $wallet->id, 'wallet_name' => ''])
        ->assertSee('{ editing: true }', false)->assertSee('wallet name field is required');

    $this->actingAs(\App\Models\User::factory()->create())->put("/wallets/$wallet->id", ['wallet_name' => 'X'])->assertNotFound();
});

test('a wallet can be deleted together with its transactions', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    [$test, $gopay] = [$user->wallets()->create(['name' => 'Test', 'opening_balance' => 1000]), $user->wallets()->create(['name' => 'GoPay', 'opening_balance' => 50])];
    $data = ['title' => 'x', 'date' => '2026-12-01'];
    $user->transactions()->create($data + ['type' => 'expense', 'amount' => 600, 'wallet_id' => $test->id]);
    $user->transactions()->create($data + ['type' => 'transfer', 'amount' => 300, 'wallet_id' => $test->id, 'target_wallet_id' => $gopay->id]);
    $user->transactions()->create($data + ['type' => 'transfer', 'amount' => 100, 'wallet_id' => $gopay->id, 'target_wallet_id' => $test->id]);
    $user->transactions()->create($data + ['type' => 'expense', 'amount' => 20, 'wallet_id' => $gopay->id, 'target_wallet_id' => $test->id]);

    // GoPay sekarang 230. Tanpa transfernya tinggal 30.
    $page = $this->get('/wallets')->assertSee('Rp 230 \\\\u2192 Rp 30', false);
    expect($page->viewData('transferEffects')[$test->id])->toBe([$gopay->id => -200.0]);

    $this->delete("/wallets/$test->id", ['transactions' => 'delete'])->assertRedirect('/wallets');

    $page = $this->get('/wallets');
    expect($user->transactions()->count())->toBe(1)
        ->and($page->viewData('wallets')->sole()->balance())->toBe(30.0)
        ->and($page->viewData('unassigned')['count'])->toBe(0)
        ->and($user->fresh()->totalBalance())->toBe(30.0);
});

test('transactions without a wallet can be listed', function () {
    $user = User::factory()->create();
    $wallet = $user->wallets()->create(['name' => 'BCA']);
    $data = ['type' => 'expense', 'amount' => 10, 'date' => '2026-12-01'];
    $user->transactions()->create($data + ['title' => 'Nyangkut']);
    $user->transactions()->create($data + ['title' => 'Biasa', 'wallet_id' => $wallet->id]);

    $page = $this->actingAs($user)->get('/transactions?wallet_id=none')->assertOk();
    expect($page->viewData('transactions')->pluck('title')->all())->toBe(['Nyangkut']);
    $this->get('/wallets')->assertSee('wallet_id=none');
});
