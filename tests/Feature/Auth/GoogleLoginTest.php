<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

function googleLogin($test, array $data = [])
{
    $data += ['id' => 'g-1', 'name' => 'Pemilik', 'email' => 'pemilik@example.com', 'verified' => true];
    $google = (new GoogleUser)->setRaw(['email_verified' => $data['verified']])->map([
        'id' => $data['id'], 'name' => $data['name'], 'email' => $data['email'],
        'avatar' => 'https://lh3.googleusercontent.com/a/foto',
    ]);
    Socialite::shouldReceive('driver->redirectUrl->user')->andReturn($google);

    return $test->get('/auth/google/callback');
}

test('new google users get a verified account with default categories', function () {
    googleLogin($this)->assertRedirect('/dashboard');

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeTrue()->and($user->categories()->count())->toBe(9);
});

test('linking an unverified account locks out whoever created it', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->unverified()->create(['email' => 'pemilik@example.com', 'password' => 'password-penyusup']);
    $token = $user->remember_token;
    DB::table('sessions')->insert(['id' => 'sesi-penyusup', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

    googleLogin($this)->assertRedirect('/dashboard')->assertSessionHas('success');

    $user->refresh();
    $this->assertAuthenticatedAs($user);
    expect(Hash::check('password-penyusup', $user->password))->toBeFalse()
        ->and($user->remember_token)->not->toBe($token)
        ->and($user->google_id)->toBe('g-1')
        ->and($user->hasVerifiedEmail())->toBeTrue();
    $this->assertDatabaseMissing('sessions', ['id' => 'sesi-penyusup']);
});

test('linking a verified account keeps its password', function () {
    $user = User::factory()->create(['email' => 'pemilik@example.com', 'password' => 'rahasia-lama']);

    googleLogin($this)->assertRedirect('/dashboard');

    expect(Hash::check('rahasia-lama', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->google_id)->toBe('g-1');
});

test('unverified google emails are rejected', function () {
    User::factory()->create(['email' => 'pemilik@example.com']);

    googleLogin($this, ['verified' => false])->assertRedirect('/login');

    $this->assertGuest();
    $this->get('/login')->assertSee('email is not verified');
});

test('an email linked to another google account is rejected', function () {
    User::factory()->create(['email' => 'pemilik@example.com', 'google_id' => 'g-lain']);

    googleLogin($this)->assertRedirect('/login')->assertSessionHas('error');

    $this->assertGuest();
});

test('returning google users are found by id and keep their uploaded photo', function () {
    $user = User::factory()->create(['email' => 'baru@example.com', 'google_id' => 'g-1', 'avatar' => '/storage/avatars/a.png']);

    googleLogin($this)->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->avatar)->toBe('/storage/avatars/a.png');
});

test('google sends users back to the address they are using', function (string $origin, array $headers, string $expected) {
    config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'rahasia']);

    $location = $this->withHeaders($headers)->get("$origin/auth/google/redirect")->headers->get('Location');
    parse_str(parse_url($location, PHP_URL_QUERY), $query);

    expect($query['redirect_uri'])->toBe("$expected/auth/google/callback");
})->with([
    ['http://localhost:8001', [], 'http://localhost:8001'],
    ['http://dompetku.up.railway.app', ['X-Forwarded-Proto' => 'https'], 'https://dompetku.up.railway.app'],
]);
