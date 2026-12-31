<?php

namespace App\Models;

use App\Enums\ReferNameAccountStatus as ReferNameAccountStatusEnum;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReferName extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'refer_code', 'user_id', 'application_id', 'category_id', 'first_name', 'middle_name',
        'last_name', 'full_name', 'date_of_birth', 'profession', 'additional_profession',
        'phone', 'email', 'profile_photo_path', 'signature_path', 'original_cv_path',
        'additional_information',         'profile_notes', 'account_status', 'profile_completion',
        'activation_token_hash', 'activation_expires_at', 'activated_at',
    ];

    protected $hidden = [
        'phone', 'email', 'profile_photo_path', 'signature_path', 'original_cv_path',
        'profile_notes', 'additional_information',
    ];

    protected function casts(): array
    {
        return [
            'account_status' => ReferNameAccountStatusEnum::class,
            'date_of_birth' => 'date',
            'profile_completion' => 'integer',
            'activation_expires_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $referName): void {
            $referName->refer_code ??= 'RN-'.strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
        });
        static::updated(function (self $referName): void {
            if ($referName->wasChanged(array_diff(array_keys($referName->getAttributes()), [
                'profile_completion', 'account_status', 'updated_at',
            ]))) {
                app(AuditLogService::class)->record('refer_name.profile_updated', $referName);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ReferNameApplication::class, 'application_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ReferNameAccountStatus::class, 'refer_name_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(ReferNameAddress::class, 'refer_name_id');
    }

    public function permanentAddress(): HasOne
    {
        return $this->hasOne(ReferNameAddress::class, 'refer_name_id')->where('type', 'permanent');
    }

    public function presentAddress(): HasOne
    {
        return $this->hasOne(ReferNameAddress::class, 'refer_name_id')->where('type', 'present');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(ReferNameExperience::class, 'refer_name_id');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(ReferNameEducation::class, 'refer_name_id');
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(ReferNameAchievement::class, 'refer_name_id');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(ReferNameSkill::class, 'refer_name_id');
    }

    public function interests(): HasMany
    {
        return $this->hasMany(ReferNameInterest::class, 'refer_name_id');
    }

    public function languages(): HasMany
    {
        return $this->hasMany(ReferNameLanguage::class, 'refer_name_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ReferNameActivity::class, 'refer_name_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ReferNameDocument::class, 'refer_name_id');
    }

    public function registeredPatients(): HasMany
    {
        return $this->hasMany(Patient::class, 'registered_refer_name_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PatientReferNameAssignment::class, 'refer_name_id');
    }

    public function assignedPatients(): BelongsToMany
    {
        return $this->belongsToMany(Patient::class, 'patient_refer_name_assignments', 'refer_name_id', 'patient_id')
            ->withPivot(['assigned_at', 'revoked_at', 'assigned_by', 'revoked_by', 'assignment_reason', 'revocation_reason'])
            ->withTimestamps();
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(PatientReferral::class, 'refer_name_id');
    }

    public function treatmentCases(): HasMany
    {
        return $this->hasMany(TreatmentCase::class, 'refer_name_id');
    }

    public function canAuthenticate(): bool
    {
        return $this->account_status === ReferNameAccountStatusEnum::Active
            && $this->user !== null
            && $this->user->is_active;
    }
}
