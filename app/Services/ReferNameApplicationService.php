<?php

namespace App\Services;

use App\Enums\ReferNameApplicationStatus;
use App\Models\ReferName;
use App\Models\ReferNameApplication;
use App\Models\ReferNameApplicationReview;
use App\Models\User;
use App\Notifications\ReferNameActivationNotification;
use App\Notifications\ReferNameNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ReferNameApplicationService
{
    public function submit(array $data): ReferNameApplication
    {
        $this->assertEligibleForApplication($data['email']);

        return DB::transaction(function () use ($data): ReferNameApplication {
            $application = ReferNameApplication::query()->create([
                ...collect($data)->only([
                    'first_name', 'middle_name', 'last_name', 'email', 'phone',
                ])->all(),
                'status' => ReferNameApplicationStatus::Pending,
                'submitted_at' => now(),
            ]);
            ReferNameApplication::query()
                ->where('email', $data['email'])
                ->where('status', ReferNameApplicationStatus::Rejected->value)
                ->where('reapplication_enabled', true)
                ->update(['reapplication_enabled' => false]);
            app(AuditLogService::class)->record('refer_name_application.public_submitted', $application);

            return $application;
        });
    }

    public function review(ReferNameApplication $application, string $status, ?string $reason, User $reviewer): ReferNameApplication
    {
        $target = ReferNameApplicationStatus::tryFrom($status);
        if (! $target) {
            throw ValidationException::withMessages(['status' => 'Invalid application status.']);
        }

        return DB::transaction(function () use ($application, $target, $reason, $reviewer): ReferNameApplication {
            $previous = $application->status;
            $application->forceFill([
                'status' => $target,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->id,
            ]);

            if ($target === ReferNameApplicationStatus::Rejected) {
                $application->rejection_reason = $reason;
            }
            if ($target === ReferNameApplicationStatus::ChangesRequested) {
                $application->changes_request = $reason;
                $application->changes_requested_at = now();
            }
            $application->save();

            ReferNameApplicationReview::query()->create([
                'application_id' => $application->id,
                'reviewed_by' => $reviewer->id,
                'from_status' => $previous,
                'to_status' => $target,
                'reason' => $reason,
                'reviewed_at' => now(),
            ]);
            app(AuditLogService::class)->recordForUser($reviewer, 'refer_name_application.reviewed', $application, [
                'previous_status' => $previous->value,
                'new_status' => $target->value,
                'reason' => $reason,
            ]);

            return $application;
        });
    }

    public function requestChanges(ReferNameApplication $application, string $reason, User $reviewer): ReferNameApplication
    {
        $application = $this->review($application, ReferNameApplicationStatus::ChangesRequested->value, $reason, $reviewer);
        $application->notify(new ReferNameNotification('application_changes_requested', 'Corrections requested', 'Please update and resubmit your Refer Name application.'));

        return $application;
    }

    public function resubmit(ReferNameApplication $application, array $data): ReferNameApplication
    {
        if ($application->status !== ReferNameApplicationStatus::ChangesRequested) {
            throw ValidationException::withMessages(['application' => 'Only applications with requested changes can be resubmitted.']);
        }

        return DB::transaction(function () use ($application, $data): ReferNameApplication {
            $application->forceFill([
                ...collect($data)->only(['first_name', 'middle_name', 'last_name', 'email', 'phone'])->all(),
                'status' => ReferNameApplicationStatus::Pending,
                'resubmitted_at' => now(),
                'changes_request' => null,
            ])->save();
            app(AuditLogService::class)->record('refer_name_application.resubmitted', $application);

            return $application;
        });
    }

    public function approve(ReferNameApplication $application, User $reviewer): ReferName
    {
        if (User::query()->where('email', $application->email)->exists()) {
            throw ValidationException::withMessages([
                'application' => 'An account already exists for this email address.',
            ]);
        }

        $activationToken = bin2hex(random_bytes(32));
        $referName = DB::transaction(function () use ($application, $reviewer, $activationToken): ReferName {
            $this->review($application, ReferNameApplicationStatus::Approved->value, null, $reviewer);
            $referName = ReferName::query()->create([
                'application_id' => $application->id,
                'first_name' => $application->first_name,
                'middle_name' => $application->middle_name,
                'last_name' => $application->last_name,
                'full_name' => collect([$application->first_name, $application->middle_name, $application->last_name])->filter()->implode(' '),
                'phone' => $application->phone,
                'email' => $application->email,
                'account_status' => 'inactive',
            ]);
            $application->forceFill(['approved_refer_name_id' => $referName->id])->save();

            $referName->forceFill([
                'activation_token_hash' => hash('sha256', $activationToken),
                'activation_expires_at' => now()->addDays(7),
            ])->save();
            app(AuditLogService::class)->recordForUser($reviewer, 'refer_name_application.approved', $application, [
                'refer_name_id' => $referName->id,
            ]);

            return $referName;
        });

        Notification::route('mail', $referName->email)->notify(new ReferNameActivationNotification(
            url('/admin/register?activation_token='.urlencode($activationToken)),
        ));
        app(AuditLogService::class)->recordForUser($reviewer, 'refer_name_activation.issued', $referName);

        return $referName;
    }

    public function reject(ReferNameApplication $application, string $reason, User $reviewer): ReferNameApplication
    {
        $application = $this->review($application, ReferNameApplicationStatus::Rejected->value, $reason, $reviewer);
        $application->notify(new ReferNameNotification('application_rejected', 'Refer Name application result', 'Your application could not be approved.'));

        return $application;
    }

    public function enableReapplication(ReferNameApplication $application, User $reviewer): ReferNameApplication
    {
        if ($application->status !== ReferNameApplicationStatus::Rejected) {
            throw ValidationException::withMessages(['application' => 'Reapplication can only be enabled for rejected applications.']);
        }
        $application->forceFill(['reapplication_enabled' => true])->save();
        app(AuditLogService::class)->recordForUser($reviewer, 'refer_name_application.reapplication_enabled', $application);

        return $application;
    }

    public function assertEligibleForApplication(string $email): void
    {
        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'An account already exists for this email address.',
            ]);
        }

        $existing = ReferNameApplication::query()
            ->where('email', $email)
            ->whereIn('status', [
                ReferNameApplicationStatus::Pending->value,
                ReferNameApplicationStatus::UnderReview->value,
                ReferNameApplicationStatus::ChangesRequested->value,
            ])
            ->exists();
        if ($existing) {
            throw ValidationException::withMessages([
                'email' => 'An active Refer Name application already exists for this email address.',
            ]);
        }

        $latestRejected = ReferNameApplication::query()
            ->where('email', $email)
            ->where('status', ReferNameApplicationStatus::Rejected->value)
            ->latest('id')
            ->first();
        if ($latestRejected && ! $latestRejected->reapplication_enabled) {
            throw ValidationException::withMessages([
                'email' => 'This application was rejected. Reapplication must be enabled by an administrator.',
            ]);
        }
    }
}
