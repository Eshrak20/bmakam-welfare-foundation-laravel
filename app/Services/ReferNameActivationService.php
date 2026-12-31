<?php

namespace App\Services;

use App\Enums\ReferNameAccountStatus;
use App\Models\ReferName;
use App\Models\User;
use App\Notifications\ReferNameNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ReferNameActivationService
{
    public function activate(string $token, string $password): ReferName
    {
        $hash = hash('sha256', $token);
        $referName = ReferName::query()->where('activation_token_hash', $hash)->first();
        if (! $referName || $referName->activated_at || ! $referName->activation_expires_at || $referName->activation_expires_at->isPast()) {
            throw ValidationException::withMessages(['token' => 'The activation link is invalid or expired.']);
        }
        if (User::query()->where('email', $referName->email)->exists()) {
            throw ValidationException::withMessages(['email' => 'An account already exists for this email address.']);
        }

        return DB::transaction(function () use ($referName, $password): ReferName {
            $user = User::query()->create([
                'name' => $referName->full_name,
                'email' => $referName->email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);

            $referName->forceFill([
                'user_id' => $user->id,
                'account_status' => ReferNameAccountStatus::Active,
                'activation_token_hash' => null,
                'activated_at' => now(),
            ])->save();
            $referName->statusHistory()->create([
                'changed_by' => $user->id,
                'previous_status' => ReferNameAccountStatus::Inactive,
                'new_status' => ReferNameAccountStatus::Active,
                'reason' => 'Account activated by applicant',
                'changed_at' => now(),
            ]);
            app(AuditLogService::class)->recordForUser($user, 'refer_name.account_activated', $referName);
            $user->notify(new ReferNameNotification('account_activated', 'Refer Name account activated', 'Your account is now active.'));

            return $referName;
        });
    }
}
