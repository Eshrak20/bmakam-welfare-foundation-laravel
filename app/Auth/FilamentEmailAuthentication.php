<?php

namespace App\Auth;

use App\Notifications\AdminLoginOtpNotification;
use App\Services\OtpService;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Illuminate\Support\Facades\RateLimiter;

class FilamentEmailAuthentication extends EmailAuthentication
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function sendCode(HasEmailAuthentication $user): bool
    {
        if (! method_exists($user, 'notify') || ! method_exists($user, 'getKey')) {
            return false;
        }

        $sessionId = request()->session()->getId();
        $sendKey = 'filament-mfa-send:'.$user->getKey().':'.$sessionId;

        if (RateLimiter::tooManyAttempts($sendKey, 2)) {
            return false;
        }

        RateLimiter::hit($sendKey, 60);

        $code = app(OtpService::class)->createLoginChallenge(
            $user,
            $sessionId,
            $this->getCodeExpiryMinutes(),
        );

        $user->notify(new AdminLoginOtpNotification(
            $code,
            $this->getCodeExpiryMinutes(),
        ));

        return true;
    }

    public function verifyCode(#[\SensitiveParameter] string $code, ?HasEmailAuthentication $user = null): bool
    {
        $user ??= \Filament\Facades\Filament::auth()->user();

        if (! $user instanceof \App\Models\User) {
            return false;
        }

        $sessionId = request()->session()->getId();
        $attemptKey = 'filament-mfa-attempt:'.$user->getKey().':'.$sessionId;

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return false;
        }

        RateLimiter::hit($attemptKey, 60);

        return app(OtpService::class)->verifyLoginChallenge(
            $user,
            $sessionId,
            $code,
            5,
        );
    }
}
