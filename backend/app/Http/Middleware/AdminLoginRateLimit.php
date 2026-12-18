<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware rate limiting untuk login admin.
 * Memblokir IP setelah terlalu banyak percobaan login gagal.
 */
class AdminLoginRateLimit
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_MINUTES = 15;

    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->isMethod('POST')) {
            return $next($request);
        }

        $key = 'admin_login_attempts_' . $request->ip();
        $attempts = Cache::get($key, 0);

        if ($attempts >= self::MAX_ATTEMPTS) {
            Log::warning('Admin login blocked - too many attempts', [
                'ip' => $request->ip(),
                'email' => $request->input('email'),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'message' => 'Terlalu banyak percobaan login. Coba lagi dalam ' . self::DECAY_MINUTES . ' menit.',
            ], 429);
        }

        $response = $next($request);

        // Jika login gagal (redirect ke login page berarti auth gagal)
        if ($response->getStatusCode() === 302 || $response->getStatusCode() === 422) {
            Cache::put($key, $attempts + 1, now()->addMinutes(self::DECAY_MINUTES));

            Log::info('Admin login attempt failed', [
                'ip' => $request->ip(),
                'email' => $request->input('email'),
                'attempt_count' => $attempts + 1,
            ]);
        } else {
            // Login berhasil, reset counter
            Cache::forget($key);
            Log::info('Admin login successful', [
                'ip' => $request->ip(),
                'email' => $request->input('email'),
            ]);
        }

        return $response;
    }
}
