<?php

namespace App\Models;

use App\Enums\ReferNameApplicationStatus;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class ReferNameApplication extends Model
{
    use HasFactory, Notifiable, SoftDeletes;

    public function routeNotificationForMail(): string
    {
        return $this->email;
    }

    protected $fillable = [
        'application_code', 'user_id', 'approved_refer_name_id', 'first_name', 'middle_name',
        'last_name', 'email', 'phone', 'status', 'rejection_reason', 'changes_request',
        'submitted_at', 'changes_requested_at', 'resubmitted_at', 'reviewed_at',
        'reviewed_by', 'reapplication_enabled',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReferNameApplicationStatus::class,
            'reapplication_enabled' => 'boolean',
            'submitted_at' => 'datetime',
            'changes_requested_at' => 'datetime',
            'resubmitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $application): void {
            $application->application_code ??= 'RNA-'.strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
        });
        static::created(fn (self $application) => app(AuditLogService::class)->record('refer_name_application.submitted', $application));
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ReferNameApplicationReview::class, 'application_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(ReferNameInvitation::class, 'application_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function referName(): BelongsTo
    {
        return $this->belongsTo(ReferName::class, 'approved_refer_name_id');
    }
}
