<?php

namespace App\Models;

use App\Services\AuditLogService;
use App\Services\TreatmentCases\TreatmentIdentifierService;
use App\Services\TreatmentCases\TreatmentFileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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
        'internal_notes', 'is_active',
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
