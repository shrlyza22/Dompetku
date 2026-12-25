<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Di Railway, X-Forwarded-For berakhir dengan alamat server Railway yang berganti-ganti,
 * sehingga batas percobaan per IP tidak pernah tercapai. Alamat pengunjung ada di X-Real-IP,
 * yang diisi oleh Railway sendiri. Harus berjalan sebelum TrustProxies.
 */
class UseRailwayClientIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->headers->get('X-Real-IP');

        if (config('app.on_railway') && filter_var($ip, FILTER_VALIDATE_IP)) {
            $request->headers->set('X-Forwarded-For', $ip);
        }

        return $next($request);
    }
}
