<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiAssistantController extends Controller
{
    public const DAILY_QUOTA = 25;

    /**
     * Context-aware AI assistant with PII masking, daily quota, and logging (F118-F125).
     */
    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $user = $request->user();
        $todayCount = DB::table('ai_logs')
            ->where('user_id', $user->id)
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if ($todayCount >= self::DAILY_QUOTA) {
            return response()->json([
                'message' => 'Kuota harian asisten AI ('.self::DAILY_QUOTA.' permintaan/hari) telah tercapai.',
            ], 429);
        }

        // Mask PII patterns (email, 16-digit NIK, phone numbers starting 62/08) before processing (F125)
        $maskedPrompt = preg_replace(
            ['/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '/\b\d{16}\b/', '/\b(?:62|08)\d{7,12}\b/'],
            ['[EMAIL_DISAMARKAN]', '[NIK_DISAMARKAN]', '[NO_HP_DISAMARKAN]'],
            $validated['prompt']
        ) ?? $validated['prompt'];

        $terms = collect(preg_split('/\s+/', strtolower($maskedPrompt)) ?: [])
            ->filter(fn (string $t): bool => strlen($t) >= 3)
            ->values();

        $productsQuery = Product::query()->with(['tenant', 'category']);
        if ($user->isTenantAdmin() && $user->tenant_id) {
            $productsQuery->where('tenant_id', $user->tenant_id);
        }

        $matchedProducts = $productsQuery
            ->where(function ($q) use ($terms): void {
                foreach ($terms as $term) {
                    $q->orWhere('name', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                }
            })
            ->limit(5)
            ->get(['id', 'name', 'slug', 'price', 'stock', 'tenant_id']);

        if ($matchedProducts->isEmpty()) {
            $answer = 'Berdasarkan data katalog TEFA Polinela yang dapat Anda akses, belum ditemukan produk spesifik untuk kata kunci tersebut. Anda dapat menanyakan nama produk, stok, atau unit prodi TEFA.';
        } else {
            $list = $matchedProducts->map(fn (Product $p): string => "{$p->name} (Rp ".number_format((float) $p->price, 0, ',', '.').", stok: {$p->stock})")->implode('; ');
            $answer = "Berikut informasi produk TEFA Polinela yang relevan dengan pertanyaan Anda: {$list}.";
        }

        $tokensUsed = str_word_count($maskedPrompt) + str_word_count($answer);
        $logId = DB::table('ai_logs')->insertGetId([
            'user_id' => $user->id,
            'prompt' => $maskedPrompt,
            'response' => $answer,
            'tokens_used' => $tokensUsed,
            'estimated_cost' => round($tokensUsed * 0.00001, 6),
            'status' => 'completed',
            'created_at' => now(),
        ]);

        return response()->json([
            'log_id' => $logId,
            'masked_prompt' => $maskedPrompt,
            'answer' => $answer,
            'matched_products' => $matchedProducts,
            'quota_remaining' => self::DAILY_QUOTA - ($todayCount + 1),
        ]);
    }

    public function logs(Request $request): JsonResponse
    {
        $logs = DB::table('ai_logs')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return response()->json(['data' => $logs]);
    }
}
