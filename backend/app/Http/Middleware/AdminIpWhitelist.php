<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware untuk membatasi akses panel admin berdasarkan IP address.
 * Aktifkan di production dengan mengisi ADMIN_ALLOWED_IPS di .env
 */
class AdminIpWhitelist
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedIps = config('admin.allowed_ips', []);

        // Jika whitelist kosong atau dinonaktifkan, izinkan semua (mode development)
        if (empty($allowedIps) || !config('admin.ip_whitelist_enabled', false)) {
            return $next($request);
        }

        $clientIp = $request->ip();

        if (!in_array($clientIp, $allowedIps, true)) {
            abort(403, 'Akses ditolak. IP Anda tidak terdaftar.');
        }

        return $next($request);
    }
}
