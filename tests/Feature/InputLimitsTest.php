<?php

use App\Models\User;

test('odd url values never break a page', function (string $url) {
    $this->actingAs(User::factory()->create())->get($url)->assertOk();
})->with([
    '/dashboard?month=abc', '/dashboard?month=99&year=2026', '/dashboard?year=abc', '/dashboard?month[]=1', '/dashboard?year=99999999999999',
    '/transactions?search[]=a', '/transactions?type[]=x&wallet_id[]=1', '/transactions?start_date=ngawur&end_date=2026-02-31', '/transactions?edit[]=1',
    '/transactions/export/pdf?search[]=x&start_date[]=1', '/transactions/export/csv?type[]=x',
]);

test('valid filters still work', function () {
    $user = User::factory()->create();
    foreach (['2026-11-30' => 'Lama', '2026-12-05' => 'Baru'] as $date => $title) {
        $user->transactions()->create(['type' => 'expense', 'title' => $title, 'amount' => 1, 'date' => $date]);
    }

    $this->actingAs($user)->get('/transactions?start_date=2026-12-01&end_date=2026-12-31&type=expense')->assertSee('Baru')->assertDontSee('Lama');
});

test('values that do not fit the database are rejected with a message', function (array $input, string $field) {
    $this->actingAs(User::factory()->create())
        ->post('/transactions', $input + ['type' => 'expense', 'title' => 'x', 'amount' => 1, 'date' => '2026-12-01'])
        ->assertSessionHasErrors($field);
})->with([
    [['amount' => '10000000000000'], 'amount'],
    [['date' => '0001-01-01'], 'date'],
    [['date' => '9999-12-31'], 'date'],
    [['description' => str_repeat('a', 5001)], 'description'],
]);

test('the largest amount and an oversized budget are handled', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/transactions', ['type' => 'expense', 'title' => 'x', 'amount' => '9999999999999.99', 'date' => '2026-12-01'])->assertSessionHasNoErrors();
    $this->postJson('/profile/budget', ['limit' => 4294967296])->assertUnprocessable();
    $this->postJson('/profile/budget', ['limit' => 4294967295])->assertOk();
});

test('the dashboard month follows Jakarta time', function () {
    // 1 Desember 00.30 WIB masih 30 November di UTC
    $this->travelTo(Carbon\Carbon::parse('2026-11-30 17:30:00', 'UTC'));

    expect($this->actingAs(User::factory()->create())->get('/dashboard')->viewData('month'))->toBe(12);
});

test('registration is limited per visitor', function () {
    $register = fn (int $i) => $this->from('/register')->post('/register', ['name' => 'a', 'email' => "a$i@example.com", 'password' => 'password123', 'password_confirmation' => 'password123']);

    foreach (range(1, 5) as $i) {
        $register($i)->assertRedirect('/dashboard');
        auth()->logout();
    }

    $register(6)->assertRedirect('/register')->assertSessionHasErrors(['email' => 'Too many attempts. Please try again later.']);
    expect(User::count())->toBe(5);

    $this->travel(61)->seconds();
    $register(7)->assertRedirect('/dashboard');
});
