<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengaturan akun tidak bisa diubah dari akun demo. Kalau emailnya bisa diganti,
 * akun demo bisa menempati email orang lain.
 */
class BlockDemoAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isDemo()) {
            return redirect()->route('profile.edit')->with('error', __('Pengaturan ini tidak tersedia di akun demo.'));
        }

        return $next($request);
    }
}
