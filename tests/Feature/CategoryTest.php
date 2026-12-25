<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->category = $this->user->categories()->create(['name' => 'Makan', 'type' => 'expense', 'color' => '#EF4444']);
});

test('categories can be listed, added, edited and deleted', function () {
    $this->get('/categories')->assertOk()->assertSee('Makan');

    $this->post('/categories', ['name' => 'Kopi', 'type' => 'expense', 'color' => '#112233'])->assertRedirect('/categories');
    $this->put("/categories/{$this->category->id}", ['name' => 'Makanan', 'color' => '#445566', 'type' => 'income'])->assertRedirect('/categories');

    expect($this->category->fresh()->only('name', 'color', 'type'))
        ->toBe(['name' => 'Makanan', 'color' => '#445566', 'type' => 'expense']);

    $trx = $this->user->transactions()->create(['type' => 'expense', 'title' => 'x', 'amount' => 1, 'date' => '2026-12-01', 'category_id' => $this->category->id]);
    $this->delete("/categories/{$this->category->id}")->assertRedirect('/categories');
    expect($trx->fresh()->category_id)->toBeNull();
});

test('duplicate names are rejected only within the same type', function () {
    $this->post('/categories', ['name' => 'Makan', 'type' => 'expense', 'color' => '#112233'])->assertSessionHasErrors('name');
    $this->post('/categories', ['name' => 'Makan', 'type' => 'income', 'color' => '#112233'])->assertSessionHasNoErrors();
    $this->put("/categories/{$this->category->id}", ['name' => 'Makan', 'color' => '#000000'])->assertSessionHasNoErrors();
});

test('a failed edit reopens that row with the message', function () {
    $this->user->categories()->create(['name' => 'Kopi', 'type' => 'expense', 'color' => '#112233']);

    $this->followingRedirects()->from('/categories')
        ->put("/categories/{$this->category->id}", ['editing_id' => $this->category->id, 'name' => 'Kopi', 'color' => '#EF4444'])
        ->assertSee('{ editing: true }', false)
        ->assertSee('has already been taken');
});

test('other users categories are out of reach', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/categories')->assertDontSee('Makan');
    $this->put("/categories/{$this->category->id}", ['name' => 'X', 'color' => '#000000'])->assertNotFound();
    $this->delete("/categories/{$this->category->id}")->assertNotFound();
});

test('transfers are not shown as expenses on the dashboard', function () {
    $a = $this->user->wallets()->create(['name' => 'BCA']);
    $b = $this->user->wallets()->create(['name' => 'GoPay']);
    $this->user->transactions()->create(['type' => 'transfer', 'title' => 'Top up', 'amount' => 500, 'date' => '2026-12-01', 'wallet_id' => $a->id, 'target_wallet_id' => $b->id]);

    $this->get('/dashboard')->assertSee('⇄ Rp 500')->assertSee('BCA ➔ GoPay')->assertDontSee('- Rp 500');
});
