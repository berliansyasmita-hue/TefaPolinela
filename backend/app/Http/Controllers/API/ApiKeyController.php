<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApiKeyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $keys = DB::table('api_keys')
            ->where('user_id', $request->user()->id)
            ->select(['id', 'name', 'prefix', 'last_used_at', 'revoked_at', 'created_at'])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $keys]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $plainKey = 'tefa_'.Str::random(40);
        $id = DB::table('api_keys')->insertGetId([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'prefix' => substr($plainKey, 0, 12),
            'key_hash' => hash('sha256', $plainKey),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'API Key dibuat. Simpan sekarang karena hanya ditampilkan satu kali.',
            'id' => $id,
            'api_key' => $plainKey,
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        DB::table('api_keys')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->update(['revoked_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'API Key dicabut.']);
    }

    public function docs(): JsonResponse
    {
        return response()->json([
            'title' => 'E-Commerce TEFA Polinela REST API Documentation',
            'version' => 'v1 / v2',
            'endpoints' => [
                ['method' => 'GET', 'path' => '/api/v1/products', 'auth' => false, 'description' => 'Daftar produk dengan filter search, category, tenant'],
                ['method' => 'POST', 'path' => '/api/v1/orders', 'auth' => false, 'description' => 'Buat pesanan atomik dengan idempotency_key'],
                ['method' => 'POST', 'path' => '/api/auth/login', 'auth' => false, 'description' => 'Autentikasi email/username + 2FA'],
                ['method' => 'GET', 'path' => '/api/reports/summary', 'auth' => true, 'description' => 'Ringkasan penjualan dari DB view'],
                ['method' => 'POST', 'path' => '/api/ai/ask', 'auth' => true, 'description' => 'Asisten AI dengan kuota harian & masking PII'],
            ],
        ]);
    }
}
