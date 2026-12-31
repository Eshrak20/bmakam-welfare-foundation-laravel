<?php

namespace App\Services;

use App\Enums\ReferNameApplicationStatus;
use App\Models\ReferNameApplication;
use App\Models\ReferNameInvitation;
use App\Models\User;
use App\Notifications\ReferNameInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ReferNameInvitationService
{
    public function create(string $email, User $creator, int $expiryDays = 7): array
    {
        $token = bin2hex(random_bytes(32));
        $invitation = DB::transaction(function () use ($email, $creator, $expiryDays, $token): ReferNameInvitation {
            $invitation = ReferNameInvitation::query()->create([
                'email' => strtolower(trim($email)),
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays($expiryDays),
                'created_by' => $creator->id,
            ]);
            app(AuditLogService::class)->recordForUser($creator, 'refer_name_invitation.created', $invitation);

            return $invitation;
        });
        Notification::route('mail', $email)->notify(new ReferNameInvitationNotification(
            url('/admin/register?invitation_token='.urlencode($token)),
            $expiryDays,
        ));

        return [$invitation, $token];
    }

    public function accept(string $token, array $data): ReferNameApplication
    {
        $hash = hash('sha256', $token);

        return DB::transaction(function () use ($hash, $data): ReferNameApplication {
            $invitation = ReferNameInvitation::query()
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();
            if (! $invitation || ! $invitation->isUsable()) {
                throw ValidationException::withMessages(['token' => 'The invitation is invalid, expired, revoked, or already used.']);
            }
            if (! hash_equals(strtolower(trim($invitation->email)), strtolower(trim($data['email'])))) {
                throw ValidationException::withMessages(['email' => 'The email must match the invited address.']);
            }
            app(ReferNameApplicationService::class)->assertEligibleForApplication($data['email']);

            $application = ReferNameApplication::query()->create([
                ...collect($data)->only(['first_name', 'middle_name', 'last_name', 'email', 'phone'])->all(),
                'status' => ReferNameApplicationStatus::Pending,
                'submitted_at' => now(),
            ]);
            $invitation->forceFill([
                'accepted_at' => now(),
                'application_id' => $application->id,
            ])->save();
            app(AuditLogService::class)->record('refer_name_invitation.accepted', $invitation);
            app(AuditLogService::class)->record('refer_name_application.invitation_submitted', $application);

            return $application;
        });
    }

    public function revoke(ReferNameInvitation $invitation, User $actor): void
    {
        $invitation->forceFill(['revoked_at' => now()])->save();
        app(AuditLogService::class)->recordForUser($actor, 'refer_name_invitation.revoked', $invitation);
    }
}
