<?php

use App\Models\User;

function tryLogin($test, string $forwarded, string $real)
{
    return $test->withServerVariables(['REMOTE_ADDR' => '100.64.0.'.random_int(1, 200)])
        ->withHeaders(['X-Forwarded-For' => $forwarded, 'X-Real-IP' => $real])
        ->post('/login', ['email' => 'korban@example.com', 'password' => 'salah']);
}

test('login attempts are limited per visitor behind Railway', function () {
    $this->freezeTime();
    config(['app.on_railway' => true]);

    // Alamat server Railway di X-Forwarded-For berganti di setiap permintaan
    foreach (range(1, 5) as $i) {
        tryLogin($this, "203.0.113.5, 152.233.0.$i", '203.0.113.5');
    }

    tryLogin($this, '203.0.113.5, 152.233.0.9', '203.0.113.5')->assertSessionHasErrors(['email' => __('auth.throttle', ['seconds' => 60, 'minutes' => 1])]);
    tryLogin($this, '198.51.100.7, 152.233.0.9', '198.51.100.7')->assertSessionHasErrors(['email' => __('auth.failed')]);
});

test('X-Real-IP is ignored outside Railway', function () {
    config(['app.on_railway' => false]);
    Route::get('/uji-ip', fn () => request()->ip());

    $this->withHeaders(['X-Real-IP' => '203.0.113.5'])->get('/uji-ip')->assertSee('127.0.0.1');
});

test('pages send security headers', function () {
    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeaderMissing('Strict-Transport-Security');

    $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
});

test('forgot password is hidden until email works', function () {
    $user = User::factory()->create();

    $this->get('/login')->assertSee('forgot-password');

    config(['mail.default' => 'log']);
    $this->get('/login')->assertOk()->assertDontSee('forgot-password');
    $this->get('/forgot-password')->assertRedirect('/login')->assertSessionHas('error');
    $this->post('/forgot-password', ['email' => $user->email])->assertRedirect('/login');
    $this->assertDatabaseEmpty('password_reset_tokens');
});
