<?php

namespace App\Models;

use App\Services\AuditLogService;
use App\Services\TreatmentCases\TreatmentIdentifierService;
use App\Services\TreatmentCases\TreatmentFileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Doctor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'full_name', 'profile_image_path', 'qualifications', 'specialty', 'designation',
        'medical_registration_number', 'official_phone', 'official_email',
        'chamber_address', 'workplace', 'professional_biography', 'languages',
        'personal_phone', 'personal_email', 'personal_address', 'internal_notes',
        'is_active', 'public_profile_approved', 'public_contact_approved',
    ];

    protected $hidden = [
        'medical_registration_number', 'personal_phone', 'personal_email',
        'personal_address', 'internal_notes', 'profile_image_path',
    ];

    protected function casts(): array
    {
        return [
            'languages' => 'array',
            'is_active' => 'boolean',
            'public_profile_approved' => 'boolean',
            'public_contact_approved' => 'boolean',
        ];
    }

    public function treatmentCases(): BelongsToMany
    {
        return $this->belongsToMany(TreatmentCase::class, 'treatment_case_doctor')
            ->withPivot(['role', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    public function patients(): Builder
    {
        return Patient::query()->whereHas('treatmentCases.doctors', fn (Builder $query) => $query->whereKey($this->getKey()));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected static function booted(): void
    {
        static::creating(function (Doctor $doctor): void {
            $doctor->doctor_code ??= app(TreatmentIdentifierService::class)
                ->uniqueCode(static::query(), 'DOC', 'doctor_code');
        });

        static::created(fn (Doctor $doctor) => app(AuditLogService::class)->record('doctor.created', $doctor));
        static::updated(function (Doctor $doctor): void {
            app(AuditLogService::class)->record('doctor.updated', $doctor);
            if ($doctor->wasChanged(['public_profile_approved', 'public_contact_approved'])) {
                app(AuditLogService::class)->record('doctor.publication_changed', $doctor);
            }
            if ($doctor->wasChanged([
                'full_name', 'qualifications', 'specialty', 'designation',
                'official_phone', 'official_email', 'chamber_address', 'workplace',
                'professional_biography', 'public_profile_approved', 'public_contact_approved',
                'profile_image_path',
            ])) {
                TreatmentCase::query()->whereHas('doctors', fn (Builder $query) => $query->whereKey($doctor->getKey()))
                    ->whereNotNull('generated_pdf_path')->update(['pdf_outdated_at' => now()]);
            }
            if (array_key_exists('profile_image_path', $doctor->getPrevious())) {
                app(TreatmentFileService::class)->deletePrivateAfterCommit($doctor->getPrevious()['profile_image_path']);
            }
        });
        static::forceDeleted(function (Doctor $doctor): void {
            app(TreatmentFileService::class)->deletePrivateAfterCommit($doctor->profile_image_path);
            app(AuditLogService::class)->record('doctor.force_deleted', $doctor);
        });
        static::deleted(fn (Doctor $doctor) => app(AuditLogService::class)->record('doctor.deleted', $doctor));
        static::deleted(fn (Doctor $doctor) => app(AuditLogService::class)->record('doctor.deleted', $doctor));
    }

    public function forceDelete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::forceDelete());
    }
}
