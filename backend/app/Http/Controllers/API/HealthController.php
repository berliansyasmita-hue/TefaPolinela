<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Health check endpoint untuk monitoring dan keep-alive.
 * URL: GET /api/health
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'ok';
        $dbLatencyMs = null;

        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);
        } catch (\Throwable $e) {
            $dbStatus = 'error';
        }

        return response()->json([
            'status'      => $dbStatus === 'ok' ? 'healthy' : 'degraded',
            'app'         => config('app.name'),
            'environment' => config('app.env'),
            'database'    => [
                'status'     => $dbStatus,
                'latency_ms' => $dbLatencyMs,
            ],
            'timestamp'   => now()->toIso8601String(),
        ], $dbStatus === 'ok' ? 200 : 503);
    }
}
