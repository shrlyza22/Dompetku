<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as GoogleUser;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    // Lempar user ke halaman login Google
    public function redirect()
    {
        return $this->google()->redirect();
    }

    // Nangkep user setelah balik dari Google
    public function callback()
    {
        try {
            $googleUser = $this->google()->user();

            // Akun dikenali dari google_id dulu, karena email bisa berubah
            $user = User::where('google_id', $googleUser->getId())->first();
            $passwordReset = false;

            if (! $user) {
                // Tanpa email terverifikasi, kita tidak tahu siapa pemilik email itu
                if (! $googleUser->getEmail() || ($googleUser->user['email_verified'] ?? false) !== true) {
                    return $this->failed(__('Email akun Google kamu belum terverifikasi.'));
                }

                $user = User::where('email', $googleUser->getEmail())->first();

                if ($user?->google_id) {
                    return $this->failed(__('Email ini sudah terhubung ke akun Google lain.'));
                }

                if ($user) {
                    $passwordReset = $this->linkExistingAccount($user, $googleUser);
                } else {
                    $user = $this->createAccount($googleUser);
                }
            }

            // Jangan timpa foto yang diunggah sendiri
            if (! $user->avatar || str_contains($user->avatar, 'googleusercontent.com')) {
                $user->update(['avatar' => $googleUser->getAvatar()]);
            }

            Auth::login($user);

            $redirect = redirect()->route('dashboard');

            return $passwordReset
                ? $redirect->with('success', __('Akun terhubung ke Google. Demi keamanan, password lama sudah tidak berlaku.'))
                : $redirect;
        } catch (\Throwable $e) {
            report($e);

            return $this->failed(__('Gagal melakukan otentikasi akun Google. Silakan coba lagi.'));
        }
    }

    /**
     * Hubungkan akun lama ke Google. Mengembalikan true jika password lamanya dimatikan.
     *
     * Kalau email akun lama belum pernah diverifikasi, bisa saja akun itu dibuat orang lain
     * dengan email ini. Google sudah membuktikan siapa pemiliknya, jadi semua akses lama dicabut.
     */
    private function linkExistingAccount(User $user, GoogleUser $googleUser): bool
    {
        $unverified = ! $user->hasVerifiedEmail();

        $user->google_id = $googleUser->getId();

        if ($unverified) {
            $user->password = Str::random(40);
            $user->has_password = false;
            $user->remember_token = Str::random(60);
            $user->email_verified_at = now();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        }

        $user->save();

        return $unverified;
    }

    private function createAccount(GoogleUser $googleUser): User
    {
        return DB::transaction(function () use ($googleUser) {
            $user = new User([
                'name'      => $googleUser->getName() ?: Str::before($googleUser->getEmail(), '@'),
                'email'     => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password'  => Str::random(40),
            ]);
            $user->has_password = false;
            $user->email_verified_at = now();
            $user->save();

            // Isi kategori bawaan untuk user baru Google
            Category::seedDefaultsForUser($user->id);

            return $user;
        });
    }

    // Alamat balik mengikuti alamat yang sedang dibuka, jadi sama di lokal maupun saat online.
    // Setiap alamat tetap harus didaftarkan di Google Cloud Console.
    private function google()
    {
        return Socialite::driver('google')->redirectUrl(route('google.callback'));
    }

    private function failed(string $message)
    {
        return redirect()->route('login')->with('error', $message);
    }
}
