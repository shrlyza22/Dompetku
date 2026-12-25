<?php

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DemoAccount;
use Carbon\CarbonImmutable;

test('every visitor gets a private demo account with sample data', function () {
    $this->travelTo('2026-12-25 10:00:00');
    $this->post('/demo')->assertRedirect('/dashboard');

    $user = auth()->user();
    expect($user->isDemo())->toBeTrue()
        ->and($user->transactions()->count())->toBeGreaterThan(150)
        ->and($user->transactions()->max('date'))->toStartWith('2026-12-25')
        ->and($user->transactions()->min('date'))->toStartWith('2026-09-01');

    foreach (['/dashboard', '/transactions', '/wallets', '/categories', '/profile'] as $url) {
        $this->get($url)->assertOk()->assertSee('You are using a demo account');
    }

    auth()->logout();
    $this->post('/demo');
    expect(auth()->id())->not->toBe($user->id);
});

test('demo wallets never go negative on any day of the month', function () {
    foreach (['2026-12-01', '2026-12-31', '2027-02-28', '2028-02-29'] as $today) {
        $this->travelTo("$today 10:00:00");
        $user = DemoAccount::create();

        foreach ($user->wallets as $wallet) {
            $balance = 0;
            $rows = $user->transactions()->orderBy('date')->orderByRaw("case type when 'income' then 0 when 'transfer' then 1 else 2 end")->get();
            foreach ($rows as $trx) {
                $balance += match (true) {
                    $trx->target_wallet_id === $wallet->id => $trx->amount,
                    $trx->wallet_id !== $wallet->id => 0,
                    $trx->type === 'income' => $trx->amount,
                    default => -$trx->amount,
                };
                if ($trx->date->gte(CarbonImmutable::parse($today)->subMonthsNoOverflow(3)->startOfMonth()->addDays(4))) {
                    expect($balance)->toBeGreaterThanOrEqual(0, "$wallet->name $trx->date");
                }
            }
        }
    }
});

test('expired demo accounts are deleted with their data, others stay', function () {
    $real = User::factory()->create();
    $real->transactions()->create(['type' => 'expense', 'title' => 'x', 'amount' => 1, 'date' => '2026-12-01']);
    DemoAccount::create();

    $this->travel(23)->hours();
    expect(DemoAccount::deleteExpired())->toBe(0);
    $this->travel(2)->hours();
    expect(DemoAccount::deleteExpired())->toBe(1);

    expect(User::pluck('id')->all())->toBe([$real->id])
        ->and(Transaction::count())->toBe(1)
        ->and(Wallet::count())->toBe(0)
        ->and(Category::count())->toBe(0);
});

test('demo accounts cannot change account settings', function () {
    config(['services.telegram.token' => 'T', 'services.telegram.username' => 'b']);
    $this->actingAs($user = DemoAccount::create());

    $this->patch('/profile', ['name' => 'x', 'email' => 'orang@example.com'])->assertSessionHas('error');
    $this->put('/password', ['password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'])->assertSessionHas('error');
    $this->delete('/profile', ['confirm_email' => $user->email])->assertSessionHas('error');
    $this->post('/telegram/connect')->assertRedirect('/profile');

    expect($user->fresh()->email)->toBe($user->email)->and($user->fresh()->has_password)->toBeFalse();
});

test('finishing the demo removes it and opens registration', function () {
    $this->actingAs($demo = DemoAccount::create())->post('/demo/selesai')->assertRedirect('/register');
    expect($demo->fresh())->toBeNull();
    $this->assertGuest();

    $this->actingAs($real = User::factory()->create())->post('/demo/selesai')->assertForbidden();
    expect($real->fresh())->not->toBeNull();
});

test('starting demos is limited', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/demo');
        auth()->logout();
    }

    $this->from('/')->followingRedirects()->post('/demo')->assertSee('Too many attempts');
    expect(User::count())->toBe(5);
});
