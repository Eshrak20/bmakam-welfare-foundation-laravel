<?php

namespace App\Services;

use App\Enums\VerificationPurpose;
use App\Models\User;
use App\Models\UserVerification;
use Illuminate\Support\Facades\Hash;
use App\Services\AuditLogService;

class OtpService
{
    public function generate(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function createLoginChallenge(User $user, string $sessionId, int $expiryMinutes = 4): string
    {
        $code = $this->generate();

        UserVerification::query()
            ->where('email', $user->email)
            ->where('purpose', VerificationPurpose::Login->value)
            ->delete();

        UserVerification::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'otp' => Hash::make($code),
            'purpose' => VerificationPurpose::Login->value,
            'attempts' => 0,
            'expired_at' => now()->addMinutes($expiryMinutes),
            'session_id' => $sessionId,
        ]);

        return $code;
    }

    public function verifyLoginChallenge(User $user, string $sessionId, string $code, int $maxAttempts = 5): bool
    {
        $verification = UserVerification::query()
            ->where('user_id', $user->id)
            ->where('email', $user->email)
            ->where('session_id', $sessionId)
            ->where('purpose', VerificationPurpose::Login->value)
            ->pending()
            ->latest()
            ->first();

        if (! $verification || $verification->attempts >= $maxAttempts) {
            $verification?->delete();
            app(AuditLogService::class)->recordForUser($user, 'mfa.challenge_failed', $user, [
                'reason' => 'missing_expired_or_attempt_limit',
            ]);
            return false;
        }

        if (! $verification->matches($code)) {
            $verification->increment('attempts');
            app(AuditLogService::class)->recordForUser($user, 'mfa.challenge_failed', $user, [
                'reason' => 'invalid_code',
            ]);
            return false;
        }

        $verification->forceFill([
            'verified_at' => now(),
            'attempts' => 0,
        ])->save();
        $verification->delete();

        app(AuditLogService::class)->recordForUser($user, 'mfa.challenge_verified', $user);

        return true;
    }
}
