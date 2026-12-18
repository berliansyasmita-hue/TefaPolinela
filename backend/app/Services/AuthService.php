<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AccountStatusLog;
use App\Models\ExternalIdentity;
use App\Models\LoginLog;
use App\Models\OtpToken;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public const MAX_FAILED_ATTEMPTS = 5;

    public const LOCKOUT_MINUTES = 15;

    /**
     * Validate password strength policy (F04).
     */
    public function validatePasswordPolicy(string $password): void
    {
        $commonPasswords = ['password', '12345678', 'qwerty123', 'admin123', 'polinela'];

        if (
            strlen($password) < 8
            || ! preg_match('/[A-Za-z]/', $password)
            || ! preg_match('/[0-9]/', $password)
            || in_array(strtolower($password), $commonPasswords, true)
        ) {
            throw ValidationException::withMessages([
                'password' => ['Kata sandi minimal 8 karakter, mengandung huruf & angka, dan bukan kata sandi umum.'],
            ]);
        }
    }

    /**
     * Register a new customer account with email verification token (F01, F02, F89).
     *
     * @return array{user: User, verification_token: string}
     */
    public function register(array $data): array
    {
        $this->validatePasswordPolicy($data['password']);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'] ?? Str::slug($data['name']).'-'.Str::lower(Str::random(4)),
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => UserRole::Customer,
            'is_active' => true,
            'privacy_accepted_at' => ! empty($data['accept_privacy']) ? now() : null,
        ]);

        if ($customerRole = Role::where('slug', 'customer')->first()) {
            $user->roles()->syncWithoutDetaching([$customerRole->id]);
        }

        $plainToken = Str::random(32);
        OtpToken::create([
            'user_id' => $user->id,
            'purpose' => 'email_verify',
            'code_hash' => Hash::make($plainToken),
            'expires_at' => now()->addHours(24),
            'created_at' => now(),
        ]);

        return [
            'user' => $user,
            'verification_token' => $plainToken,
        ];
    }

    /**
     * Verify email using one-time token (F89).
     */
    public function verifyEmail(string $email, string $token): User
    {
        $user = User::where('email', $email)->firstOrFail();

        $otp = OtpToken::where('user_id', $user->id)
            ->where('purpose', 'email_verify')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || ! Hash::check($token, $otp->code_hash)) {
            throw ValidationException::withMessages([
                'token' => ['Token verifikasi email tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $otp->update(['used_at' => now()]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * Authenticate by email or username with lockout, login history, and optional 2FA (F03, F05, F06, F09, F10).
     *
     * @return array{requires_2fa: bool, challenge_token?: string, otp_preview?: string, token?: string, user: User, session?: UserSession}
     */
    public function login(string $identifier, string $password, Request $request): array
    {
        $user = User::where('email', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            $this->recordLogin($user, $identifier, $request, 'locked', 'Akun terkunci sementara');
            throw ValidationException::withMessages([
                'identifier' => ['Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi nanti.'],
            ]);
        }

        if (! $user || ! Hash::check($password, $user->password)) {
            if ($user) {
                $attempts = $user->failed_login_attempts + 1;
                $updates = ['failed_login_attempts' => $attempts];

                if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
                    $updates['locked_until'] = now()->addMinutes(self::LOCKOUT_MINUTES);
                }

                $user->forceFill($updates)->save();
            }

            $this->recordLogin($user, $identifier, $request, 'failed', 'Kredensial tidak cocok');
            throw ValidationException::withMessages([
                'identifier' => ['Email/nama pengguna atau kata sandi salah.'],
            ]);
        }

        if (! $user->is_active) {
            $this->recordLogin($user, $identifier, $request, 'failed', 'Akun dinonaktifkan');
            throw ValidationException::withMessages([
                'identifier' => ['Akun Anda sedang dinonaktifkan. Hubungi administrator.'],
            ]);
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        if ($user->two_factor_enabled) {
            $otpCode = (string) random_int(100000, 999999);
            $otp = OtpToken::create([
                'user_id' => $user->id,
                'purpose' => '2fa',
                'code_hash' => Hash::make($otpCode),
                'expires_at' => now()->addMinutes(10),
                'created_at' => now(),
            ]);

            return [
                'requires_2fa' => true,
                'challenge_token' => (string) $otp->id,
                'otp_preview' => app()->environment('production') ? null : $otpCode,
                'user' => $user,
            ];
        }

        return $this->issueSession($user, $identifier, $request);
    }

    /**
     * Complete 2FA OTP verification (F10).
     *
     * @return array{requires_2fa: bool, token: string, user: User, session: UserSession}
     */
    public function verifyTwoFactor(int $userId, string $code, Request $request): array
    {
        $user = User::findOrFail($userId);

        $otp = OtpToken::where('user_id', $user->id)
            ->where('purpose', '2fa')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || ! Hash::check($code, $otp->code_hash)) {
            $this->recordLogin($user, $user->email, $request, 'failed', 'Kode OTP 2FA salah');
            throw ValidationException::withMessages([
                'code' => ['Kode verifikasi dua langkah tidak valid atau kedaluwarsa.'],
            ]);
        }

        $otp->update(['used_at' => now()]);

        return $this->issueSession($user, $user->email, $request);
    }

    /**
     * Issue a Sanctum token and tracked UserSession row (F09, F88).
     *
     * @return array{requires_2fa: bool, token: string, user: User, session: UserSession}
     */
    public function issueSession(User $user, string $identifier, Request $request): array
    {
        $deviceName = $request->header('X-Device-Name', 'Web Browser');
        $newToken = $user->createToken($deviceName, ['*'], now()->addDays(7));

        $session = UserSession::create([
            'user_id' => $user->id,
            'token_id' => $newToken->accessToken->id,
            'ip_address' => $request->ip(),
            'device_name' => $deviceName,
            'user_agent' => (string) $request->userAgent(),
            'is_trusted' => false,
            'last_active_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);

        $this->recordLogin($user, $identifier, $request, 'success', null);

        return [
            'requires_2fa' => false,
            'token' => $newToken->plainTextToken,
            'user' => $user->fresh(),
            'session' => $session,
        ];
    }

    /**
     * Request a one-time passwordless magic link (F87).
     */
    public function createMagicLinkToken(string $email): string
    {
        $user = User::where('email', $email)->where('is_active', true)->firstOrFail();
        $plainToken = Str::random(40);

        OtpToken::create([
            'user_id' => $user->id,
            'purpose' => 'magic_link',
            'code_hash' => Hash::make($plainToken),
            'expires_at' => now()->addMinutes(15),
            'created_at' => now(),
        ]);

        return $plainToken;
    }

    /**
     * Consume magic link token and sign in (F87).
     *
     * @return array{requires_2fa: bool, token: string, user: User, session: UserSession}
     */
    public function loginWithMagicLink(string $email, string $token, Request $request): array
    {
        $user = User::where('email', $email)->where('is_active', true)->firstOrFail();

        $otp = OtpToken::where('user_id', $user->id)
            ->where('purpose', 'magic_link')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || ! Hash::check($token, $otp->code_hash)) {
            throw ValidationException::withMessages([
                'token' => ['Tautan masuk tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $otp->update(['used_at' => now()]);

        return $this->issueSession($user, $email, $request);
    }

    /**
     * Create one-time hashed password reset token (F07).
     */
    public function createPasswordResetToken(string $email): string
    {
        $user = User::where('email', $email)->firstOrFail();
        $plainToken = Str::random(32);

        OtpToken::create([
            'user_id' => $user->id,
            'purpose' => 'password_reset',
            'code_hash' => Hash::make($plainToken),
            'expires_at' => now()->addMinutes(30),
            'created_at' => now(),
        ]);

        return $plainToken;
    }

    /**
     * Reset password using one-time hashed token (F07).
     */
    public function resetPassword(string $email, string $token, string $newPassword): void
    {
        $this->validatePasswordPolicy($newPassword);
        $user = User::where('email', $email)->firstOrFail();

        $otp = OtpToken::where('user_id', $user->id)
            ->where('purpose', 'password_reset')
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $otp || ! Hash::check($token, $otp->code_hash)) {
            throw ValidationException::withMessages([
                'token' => ['Token reset kata sandi tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $otp->update(['used_at' => now()]);
        $user->forceFill([
            'password' => $newPassword,
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
    }

    /**
     * Change password after confirming current password (F08).
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi lama tidak sesuai.'],
            ]);
        }

        $this->validatePasswordPolicy($newPassword);
        $user->forceFill(['password' => $newPassword])->save();
    }

    /**
     * OAuth login via Google (or simulation) linked to external_identities (F82, F83).
     *
     * @return array{requires_2fa: bool, token: string, user: User, session: UserSession}
     */
    public function loginWithGoogle(string $providerUserId, string $email, string $name, Request $request): array
    {
        $identity = ExternalIdentity::where('provider', 'google')
            ->where('provider_user_id', $providerUserId)
            ->first();

        if ($identity) {
            $user = $identity->user;
        } else {
            $user = User::where('email', $email)->first();

            if (! $user) {
                $user = User::create([
                    'name' => $name,
                    'username' => Str::slug($name).'-'.Str::lower(Str::random(4)),
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => Str::random(24),
                    'role' => UserRole::Customer,
                    'is_active' => true,
                ]);
            }

            ExternalIdentity::create([
                'user_id' => $user->id,
                'provider' => 'google',
                'provider_user_id' => $providerUserId,
                'provider_email' => $email,
            ]);
        }

        return $this->issueSession($user, $email, $request);
    }

    /**
     * Revoke all active sessions & Sanctum tokens for a user (F09).
     */
    public function logoutAllSessions(User $user): void
    {
        $user->tokens()->delete();
        $user->userSessions()->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    /**
     * Toggle user activation status with mandatory recorded reason (F11).
     */
    public function setAccountStatus(User $targetUser, bool $isActive, string $reason, ?int $actorId): AccountStatusLog
    {
        $targetUser->forceFill(['is_active' => $isActive])->save();

        if (! $isActive) {
            $this->logoutAllSessions($targetUser);
        }

        return AccountStatusLog::create([
            'user_id' => $targetUser->id,
            'changed_by' => $actorId,
            'is_active' => $isActive,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    private function recordLogin(?User $user, string $identifier, Request $request, string $status, ?string $reason): void
    {
        LoginLog::create([
            'user_id' => $user?->id,
            'identifier' => $identifier,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'status' => $status,
            'failure_reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
