<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:60', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'accept_privacy' => ['nullable', 'boolean'],
        ]);

        $result = $this->authService->register($validated);

        return response()->json([
            'message' => 'Pendaftaran berhasil. Silakan verifikasi email Anda.',
            'user' => $result['user'],
            'verification_token' => app()->environment('production') ? null : $result['verification_token'],
        ], 201);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
        ]);

        $user = $this->authService->verifyEmail($validated['email'], $validated['token']);

        return response()->json([
            'message' => 'Email berhasil diverifikasi.',
            'user' => $user,
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $result = $this->authService->login($validated['identifier'], $validated['password'], $request);

        return response()->json($result);
    }

    public function verifyTwoFactor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'code' => ['required', 'string'],
        ]);

        $result = $this->authService->verifyTwoFactor((int) $validated['user_id'], $validated['code'], $request);

        return response()->json($result);
    }

    public function magicLinkRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $token = $this->authService->createMagicLinkToken($validated['email']);

        return response()->json([
            'message' => 'Tautan masuk sekali pakai telah dibuat.',
            'magic_token' => app()->environment('production') ? null : $token,
        ]);
    }

    public function magicLinkVerify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
        ]);

        return response()->json($this->authService->loginWithMagicLink($validated['email'], $validated['token'], $request));
    }

    public function oauthGoogle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider_user_id' => ['required', 'string'],
            'email' => ['required', 'email'],
            'name' => ['required', 'string'],
        ]);

        return response()->json(
            $this->authService->loginWithGoogle(
                $validated['provider_user_id'],
                $validated['email'],
                $validated['name'],
                $request
            )
        );
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $token = $this->authService->createPasswordResetToken($validated['email']);

        return response()->json([
            'message' => 'Token pemulihan kata sandi sekali pakai telah dibuat.',
            'reset_token' => app()->environment('production') ? null : $token,
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $this->authService->resetPassword($validated['email'], $validated['token'], $validated['password']);

        return response()->json(['message' => 'Kata sandi berhasil diperbarui.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $this->authService->changePassword($request->user(), $validated['current_password'], $validated['new_password']);

        return response()->json(['message' => 'Kata sandi berhasil diganti.']);
    }

    public function toggleTwoFactor(Request $request): JsonResponse
    {
        $validated = $request->validate(['enabled' => ['required', 'boolean']]);
        $request->user()->forceFill(['two_factor_enabled' => $validated['enabled']])->save();

        return response()->json([
            'message' => $validated['enabled'] ? 'Verifikasi dua langkah diaktifkan.' : 'Verifikasi dua langkah dinonaktifkan.',
            'two_factor_enabled' => $validated['enabled'],
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        return response()->json([
            'sessions' => $request->user()->userSessions()->latest('id')->get(),
        ]);
    }

    public function trustDevice(Request $request, int $sessionId): JsonResponse
    {
        $session = UserSession::where('user_id', $request->user()->id)->findOrFail($sessionId);
        $session->update(['is_trusted' => true]);

        return response()->json(['message' => 'Perangkat ditandai tepercaya.', 'session' => $session]);
    }

    public function revokeSession(Request $request, int $sessionId): JsonResponse
    {
        $session = UserSession::where('user_id', $request->user()->id)->findOrFail($sessionId);
        $session->update(['revoked_at' => now()]);
        if ($session->token_id) {
            $request->user()->tokens()->where('id', $session->token_id)->delete();
        }

        return response()->json(['message' => 'Sesi perangkat dicabut.']);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $this->authService->logoutAllSessions($request->user());

        return response()->json(['message' => 'Seluruh sesi di semua perangkat telah diakhiri.']);
    }

    public function loginHistory(Request $request): JsonResponse
    {
        return response()->json([
            'logs' => $request->user()->loginLogs()->latest('id')->limit(50)->get(),
        ]);
    }

    public function setAccountStatus(Request $request, int $userId): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasPermission('users.manage'), 403);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:5'],
        ]);

        $targetUser = User::findOrFail($userId);
        $log = $this->authService->setAccountStatus($targetUser, $validated['is_active'], $validated['reason'], $request->user()->id);

        return response()->json([
            'message' => 'Status akun diperbarui.',
            'log' => $log,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $user,
            'permissions' => $user->allPermissions(),
            'roles' => $user->roles()->get(),
        ]);
    }
}
