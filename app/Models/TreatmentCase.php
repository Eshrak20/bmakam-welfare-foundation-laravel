<?php

namespace App\Models;

use App\Enums\PublicPatientIdentity;
use App\Enums\TreatmentCaseStatus;
use App\Enums\TreatmentConsentStatus;
use App\Services\AuditLogService;
use App\Services\TreatmentCases\TreatmentFileService;
use App\Services\TreatmentCases\TreatmentIdentifierService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class TreatmentCase extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id', 'refer_name_id', 'title', 'slug', 'short_description', 'description',
        'diagnosis', 'treatment_details', 'treatment_plan', 'procedures_performed',
        'treatment_outcome', 'progress_information', 'follow_up_information',
        'treatment_start_date', 'treatment_end_date', 'status', 'is_active',
        'is_featured', 'sort_order', 'public_identity_type', 'public_display_name',
        'public_name_approved', 'publish_patient_age', 'publish_patient_gender',
        'public_disease_types_approved', 'public_disease_types_approved_at',
        'public_disease_types_approved_by',
        'consent_status', 'consent_at', 'consent_notes', 'consent_document_path',
        'publication_approved', 'publication_approved_at', 'publication_approved_by',
        'published_at', 'seo_title', 'seo_description', 'created_by', 'updated_by',
        'generated_pdf_path', 'pdf_generated_at', 'pdf_outdated_at',
    ];

    protected $hidden = [
        'diagnosis', 'treatment_plan', 'progress_information', 'follow_up_information',
        'consent_status', 'consent_at', 'consent_notes', 'consent_document_path',
        'publication_approved', 'publication_approved_at', 'publication_approved_by',
        'public_disease_types_approved', 'public_disease_types_approved_at',
        'public_disease_types_approved_by',
        'generated_pdf_path', 'pdf_outdated_at', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => TreatmentCaseStatus::class,
            'consent_status' => TreatmentConsentStatus::class,
            'public_identity_type' => PublicPatientIdentity::class,
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'public_name_approved' => 'boolean',
            'publish_patient_age' => 'boolean',
            'publish_patient_gender' => 'boolean',
            'public_disease_types_approved' => 'boolean',
            'publication_approved' => 'boolean',
            'treatment_start_date' => 'date',
            'treatment_end_date' => 'date',
            'public_disease_types_approved_at' => 'datetime',
            'consent_at' => 'datetime',
            'publication_approved_at' => 'datetime',
            'published_at' => 'datetime',
            'pdf_generated_at' => 'datetime',
            'pdf_outdated_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function referName(): BelongsTo
    {
        return $this->belongsTo(ReferName::class, 'refer_name_id');
    }

    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(Doctor::class, 'treatment_case_doctor')
            ->withPivot(['role', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(TreatmentImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TreatmentDocument::class)->orderBy('sort_order')->orderBy('id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publication_approved_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', TreatmentCaseStatus::Published->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->published()
            ->active()
            ->where('publication_approved', true)
            ->whereNotNull('publication_approved_at')
            ->where('consent_status', TreatmentConsentStatus::Consented->value)
            ->whereNotNull('consent_at')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('patient', fn (Builder $patient) => $patient->whereNull('deleted_at')->where('is_active', true))
            ->whereHas('doctors', fn (Builder $doctor) => $doctor->where('is_active', true));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === TreatmentCaseStatus::Published
            && $this->is_active
            && $this->publication_approved
            && $this->publication_approved_at !== null
            && $this->consent_status === TreatmentConsentStatus::Consented
            && $this->consent_at !== null
            && $this->published_at !== null
            && $this->published_at->isPast()
            && $this->patient()->where('is_active', true)->exists()
            && $this->doctors()->where('is_active', true)->exists();
    }

    protected static function booted(): void
    {
        static::creating(function (TreatmentCase $case): void {
            $identifiers = app(TreatmentIdentifierService::class);
            $case->case_code ??= $identifiers->uniqueCode(static::query(), 'TC', 'case_code');
            $case->slug = $identifiers->uniqueSlug(
                static::query(),
                filled($case->slug) ? $case->slug : $case->title,
            );
            $case->created_by ??= auth()->id();
            $case->updated_by ??= auth()->id();
        });

        static::updating(function (TreatmentCase $case): void {
            $case->updated_by = auth()->id() ?? $case->updated_by;
            if ($case->isDirty('slug') || $case->isDirty('title')) {
                $case->slug = app(TreatmentIdentifierService::class)->uniqueSlug(
                    static::query(),
                    filled($case->slug) ? $case->slug : $case->title,
                    $case->getKey(),
                );
            }
            if ($case->isDirty([
                'title', 'short_description', 'description', 'diagnosis',
                'treatment_details', 'treatment_plan', 'procedures_performed',
                'treatment_outcome', 'treatment_start_date', 'treatment_end_date',
                'public_identity_type', 'public_display_name', 'public_name_approved',
                'publish_patient_age', 'publish_patient_gender', 'status', 'is_active',
                'consent_status', 'consent_at', 'publication_approved',
                'publication_approved_at', 'published_at',
            ])) {
                if (filled($case->generated_pdf_path)) {
                    $case->pdf_outdated_at = now();
                }
            }
            if ($case->isDirty('publication_approved')) {
                if ($case->publication_approved) {
                    $case->publication_approved_at ??= now();
                    $case->publication_approved_by ??= auth()->id();
                } else {
                    $case->publication_approved_at = null;
                    $case->publication_approved_by = null;
                }
            }
            if ($case->isDirty('consent_status') && $case->consent_status === TreatmentConsentStatus::Revoked) {
                $case->public_disease_types_approved = false;
                $case->public_disease_types_approved_at = null;
                $case->public_disease_types_approved_by = null;
            }
        });

        static::created(function (TreatmentCase $case): void {
            app(AuditLogService::class)->record('treatment_case.created', $case);
            if ($case->consent_status === TreatmentConsentStatus::Consented) {
                app(AuditLogService::class)->record('treatment_case.consent_recorded', $case);
            }
            if ($case->publication_approved) {
                app(AuditLogService::class)->record('treatment_case.publication_approved', $case);
            }
        });
        static::updated(function (TreatmentCase $case): void {
            app(AuditLogService::class)->record('treatment_case.updated', $case);
            if ($case->wasChanged(['consent_status', 'consent_at'])) {
                app(AuditLogService::class)->record('treatment_case.consent_changed', $case);
            }
            if ($case->wasChanged(['publication_approved', 'publication_approved_at', 'status'])) {
                app(AuditLogService::class)->record('treatment_case.publication_changed', $case);
            }
            if ($case->wasChanged('public_disease_types_approved')) {
                app(AuditLogService::class)->record('treatment_case.disease_types_publication_changed', $case);
            }
        });
        static::updated(function (TreatmentCase $case): void {
            if (array_key_exists('consent_document_path', $case->getPrevious())) {
                app(TreatmentFileService::class)->deletePrivateAfterCommit($case->getPrevious()['consent_document_path']);
            }
        });
        static::forceDeleting(function (TreatmentCase $case): void {
            $case->images()->withTrashed()->get()->each->forceDelete();
            $case->documents()->withTrashed()->get()->each->forceDelete();
        });
        static::forceDeleted(function (TreatmentCase $case): void {
            app(TreatmentFileService::class)->deletePrivateAfterCommit($case->generated_pdf_path);
            app(TreatmentFileService::class)->deletePrivateAfterCommit($case->consent_document_path);
            app(AuditLogService::class)->record('treatment_case.force_deleted', $case);
        });
        static::deleted(fn (TreatmentCase $case) => app(AuditLogService::class)->record('treatment_case.deleted', $case));
    }

    public function forceDelete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::forceDelete());
    }
}
