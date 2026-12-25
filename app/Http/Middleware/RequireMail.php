<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selama MAIL_MAILER masih "log", email tidak pernah sampai ke user.
 * Lebih baik bilang belum tersedia daripada bilang emailnya sudah dikirim.
 */
class RequireMail
{
    public static function ready(): bool
    {
        return config('mail.default') !== 'log';
    }

    public function handle(Request $request, Closure $next): Response
    {
        return self::ready()
            ? $next($request)
            : redirect()->route('login')->with('error', __('Lupa password belum tersedia.'));
    }
}
