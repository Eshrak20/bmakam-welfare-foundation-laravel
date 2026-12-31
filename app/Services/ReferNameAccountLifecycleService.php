<?php

namespace App\Services;

use App\Enums\ReferNameAccountStatus;
use App\Models\ReferName;
use App\Models\ReferNameAccountStatus as StatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReferNameAccountLifecycleService
{
    public function transition(ReferName $referName, ReferNameAccountStatus $target, string $reason, User $actor): ReferName
    {
        $current = $referName->account_status;
        if ($current === ReferNameAccountStatus::Revoked) {
            throw ValidationException::withMessages(['status' => 'A revoked Refer Name account cannot be changed.']);
        }
        if (! in_array($target, [ReferNameAccountStatus::Active, ReferNameAccountStatus::Inactive, ReferNameAccountStatus::Suspended, ReferNameAccountStatus::Revoked], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid account status.']);
        }

        return DB::transaction(function () use ($referName, $current, $target, $reason, $actor): ReferName {
            $referName->forceFill(['account_status' => $target])->save();
            if ($referName->user) {
                $referName->user->forceFill(['is_active' => $target === ReferNameAccountStatus::Active])->save();
            }
            StatusHistory::query()->create([
                'refer_name_id' => $referName->id,
                'changed_by' => $actor->id,
                'previous_status' => $current,
                'new_status' => $target,
                'reason' => $reason,
                'changed_at' => now(),
            ]);
            app(AuditLogService::class)->recordForUser($actor, 'refer_name.account_status_changed', $referName, [
                'previous_status' => $current->value,
                'new_status' => $target->value,
                'reason' => $reason,
            ]);
            return $referName;
        });
    }
}
