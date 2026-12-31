<?php

namespace App\Models;

use App\Services\AuditLogService;
use App\Services\TreatmentCases\TreatmentFileService;
use App\Services\TreatmentCases\TreatmentIdentifierService;
use App\Support\Rbac\AuthorizesPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Patient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'full_name', 'date_of_birth', 'age', 'gender', 'phone', 'email', 'address',
        'blood_group', 'emergency_contact_name', 'emergency_contact_phone',
        'medical_history', 'allergies', 'photograph_path', 'preferred_language',
        'internal_notes', 'is_active', 'registered_refer_name_id', 'registration_status',
    ];

    protected $hidden = [
        'phone', 'email', 'address', 'blood_group',
        'emergency_contact_name', 'emergency_contact_phone',
        'medical_history', 'allergies', 'photograph_path', 'internal_notes',
        'date_of_birth', 'age', 'gender',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
            'age' => 'integer',
        ];
    }

    public function treatmentCases(): HasMany
    {
        return $this->hasMany(TreatmentCase::class);
    }

    public function registeredReferName(): BelongsTo
    {
        return $this->belongsTo(ReferName::class, 'registered_refer_name_id');
    }

    public function referNameAssignments(): HasMany
    {
        return $this->hasMany(PatientReferNameAssignment::class);
    }

    public function activeReferNames(): BelongsToMany
    {
        return $this->belongsToMany(ReferName::class, 'patient_refer_name_assignments', 'patient_id', 'refer_name_id')
            ->withPivot(['assigned_at', 'revoked_at', 'assigned_by', 'revoked_by', 'assignment_reason', 'revocation_reason'])
            ->withTimestamps()
            ->wherePivotNull('revoked_at');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(PatientReferral::class);
    }

    public function diseaseTypes(): BelongsToMany
    {
        return $this->belongsToMany(DiseaseType::class, 'disease_type_patient')
            ->using(DiseaseTypePatient::class)
            ->withTimestamps()
            ->orderBy('disease_types.sort_order')
            ->orderBy('disease_types.name_en');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if (AuthorizesPermissions::check($user, 'patients.view_all')) {
            return $query;
        }

        if (! AuthorizesPermissions::any($user, ['patients.view', 'patients.view_assigned'])) {
            return $query->whereRaw('1 = 0');
        }

        $referName = $user->referName;
        if (! $referName) {
            return AuthorizesPermissions::check($user, 'patients.view')
                ? $query
                : $query->whereRaw('1 = 0');
        }

        if (! $referName->canAuthenticate()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($referName): void {
            $query->where('registered_refer_name_id', $referName->id)
                ->orWhereHas('activeReferNames', fn (Builder $referNames) => $referNames->whereKey($referName->id));
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected static function booted(): void
    {
        static::creating(function (Patient $patient): void {
            $patient->patient_code ??= app(TreatmentIdentifierService::class)
                ->uniqueCode(static::query(), 'PAT', 'patient_code');
        });

        static::created(fn (Patient $patient) => app(AuditLogService::class)->record('patient.created', $patient));
        static::updated(function (Patient $patient): void {
            app(AuditLogService::class)->record('patient.updated', $patient);
            if (array_key_exists('photograph_path', $patient->getPrevious())) {
                app(TreatmentFileService::class)->deletePrivateAfterCommit($patient->getPrevious()['photograph_path']);
            }
            if ($patient->wasChanged(['age', 'date_of_birth', 'gender'])) {
                TreatmentCase::query()->where('patient_id', $patient->getKey())
                    ->whereNotNull('generated_pdf_path')->update(['pdf_outdated_at' => now()]);
            }
        });
        static::forceDeleted(function (Patient $patient): void {
            app(TreatmentFileService::class)->deletePrivateAfterCommit($patient->photograph_path);
            app(AuditLogService::class)->record('patient.force_deleted', $patient);
        });
        static::deleted(fn (Patient $patient) => app(AuditLogService::class)->record('patient.deleted', $patient));
    }

    public function forceDelete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::forceDelete());
    }
}
