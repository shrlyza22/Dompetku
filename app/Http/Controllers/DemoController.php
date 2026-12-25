<?php

namespace App\Http\Controllers;

use App\Services\DemoAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    public function start(Request $request)
    {
        Auth::login(DemoAccount::create());
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // Hapus akun demo lalu lanjut membuat akun sungguhan
    public function finish(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isDemo(), 403);

        $locale = app()->getLocale();
        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()->route('register');
    }
}
