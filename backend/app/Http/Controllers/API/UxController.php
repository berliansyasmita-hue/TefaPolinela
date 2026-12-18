<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class UxController extends Controller
{
    public function notifications(Request $request): JsonResponse
    {
        $items = DB::table('in_app_notifications')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return response()->json(['data' => $items]);
    }

    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        DB::table('in_app_notifications')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function savePii(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        DB::table('user_pii_profiles')->updateOrInsert(
            ['user_id' => $request->user()->id],
            [
                'encrypted_nik' => Crypt::encryptString($validated['nik']),
                'key_version' => 1,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Data pribadi terenkripsi berhasil disimpan.',
            'masked_nik' => $this->maskString($validated['nik']),
        ]);
    }

    public function getPii(Request $request): JsonResponse
    {
        $row = DB::table('user_pii_profiles')->where('user_id', $request->user()->id)->first();
        if (! $row || ! $row->encrypted_nik) {
            return response()->json(['masked_nik' => null, 'key_version' => null]);
        }

        $plain = Crypt::decryptString($row->encrypted_nik);

        return response()->json([
            'masked_nik' => $this->maskString($plain),
            'key_version' => $row->key_version,
        ]);
    }

    public function exportPersonalData(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $user->only(['id', 'name', 'username', 'email', 'role', 'created_at']),
            'login_logs' => $user->loginLogs()->latest('id')->limit(50)->get(),
            'orders' => DB::table('orders')->where('user_id', $user->id)->get(),
        ]);
    }

    public function translations(Request $request): JsonResponse
    {
        $locale = $request->query('locale', 'id');

        return response()->json([
            'locale' => $locale,
            'items' => DB::table('translations')->where('locale', $locale)->pluck('value', 'key'),
        ]);
    }

    public function addComment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entity_type' => ['required', 'string'],
            'entity_id' => ['required', 'integer'],
            'body' => ['required', 'string', 'min:2'],
            'mentioned_user_ids' => ['nullable', 'array'],
        ]);

        $id = DB::table('document_comments')->insertGetId([
            'entity_type' => $validated['entity_type'],
            'entity_id' => $validated['entity_id'],
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
            'mentioned_user_ids' => json_encode($validated['mentioned_user_ids'] ?? []),
            'created_at' => now(),
        ]);

        return response()->json(['id' => $id, 'message' => 'Komentar ditambahkan.'], 201);
    }

    private function maskString(string $value): string
    {
        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($value, 0, 2).str_repeat('*', $len - 4).substr($value, -2);
    }
}
