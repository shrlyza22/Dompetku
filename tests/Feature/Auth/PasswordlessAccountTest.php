<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->user = User::factory()->create(['google_id' => 'g1']);
    $this->user->forceFill(['has_password' => false])->save();
    $this->actingAs($this->user);
});

test('google users can create a password once without the old one', function () {
    $this->get('/profile')->assertSee('Create a Password')->assertDontSee('Current Password');

    $new = ['password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'];
    $this->put('/password', $new)->assertSessionHasNoErrors();
    expect(Hash::check('rahasia-baru', $this->user->fresh()->password))->toBeTrue()
        ->and($this->user->fresh()->has_password)->toBeTrue();

    // Setelah punya password, password lama wajib diisi
    $this->put('/password', $new)->assertSessionHasErrorsIn('updatePassword', 'current_password');
    $this->get('/profile')->assertSee('Current Password');
});

test('google users delete their account by typing their email', function () {
    $this->delete('/profile', ['confirm_email' => 'salah@example.com'])->assertSessionHasErrorsIn('userDeletion', 'confirm_email');
    $this->delete('/profile', ['confirm_email' => ['x']])->assertSessionHasErrorsIn('userDeletion', 'confirm_email');
    $this->delete('/profile')->assertSessionHasErrorsIn('userDeletion', 'confirm_email');
    expect($this->user->fresh())->not->toBeNull();

    // Salah ketik tidak boleh masuk ke kolom email profil
    $this->followingRedirects()->from('/profile')->delete('/profile', ['confirm_email' => 'salah@example.com'])
        ->assertSee('does not match your account email')->assertDontSee('salah@example.com');
    $this->flushSession()->actingAs($this->user);

    $this->delete('/profile', ['confirm_email' => strtoupper($this->user->email)])->assertRedirect('/');
    expect($this->user->fresh())->toBeNull();
});

test('users with a password cannot delete their account with only an email', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->delete('/profile', ['confirm_email' => $user->email])->assertSessionHasErrorsIn('userDeletion', 'password');
    expect($user->fresh())->not->toBeNull();
});
