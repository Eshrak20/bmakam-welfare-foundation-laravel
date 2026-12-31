<?php

namespace App\Services\TreatmentCases;

use App\Enums\TreatmentConsentStatus;
use App\Models\Doctor;
use App\Models\TreatmentCase;
use App\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TreatmentCaseService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function synchronizeDoctors(TreatmentCase $case, array $assignments): void
    {
        $doctorIds = array_map(
            static fn (array $assignment): int => (int) ($assignment['doctor_id'] ?? 0),
            $assignments,
        );

        if ($doctorIds === []
            || in_array(0, $doctorIds, true)
            || count($doctorIds) !== count(array_unique($doctorIds))
            || Doctor::query()->active()->whereIn('id', $doctorIds)->count() !== count($doctorIds)) {
            throw ValidationException::withMessages([
                'doctors' => 'Select at least one active existing doctor, without duplicates.',
            ]);
        }

        DB::transaction(function () use ($case, $assignments): void {
            $case->doctors()->sync(collect($assignments)->mapWithKeys(
                fn (array $assignment, int $index): array => [
                    (int) $assignment['doctor_id'] => [
                        'role' => filled($assignment['role'] ?? null) ? $assignment['role'] : null,
                        'sort_order' => $index,
                    ],
                ],
            )->all());

            if ($case->exists) {
                $case->newQuery()->whereKey($case->getKey())->whereNotNull('generated_pdf_path')
                    ->update(['pdf_outdated_at' => now()]);
                $this->audit->record('treatment_case.doctors_changed', $case);
            }
        });
    }

    public function publicCases(array $filters = []): LengthAwarePaginator
    {
        $query = TreatmentCase::query()->publiclyVisible()->with([
            'patient:id,age,date_of_birth,gender',
            'patient.diseaseTypes' => fn ($diseaseTypes) => $diseaseTypes->active(),
            'doctors' => fn ($doctors) => $doctors->active()
                ->where('public_profile_approved', true)
                ->select([
                    'doctors.id', 'doctors.doctor_code', 'doctors.full_name', 'doctors.profile_image_path',
                    'doctors.qualifications', 'doctors.specialty', 'doctors.designation', 'doctors.official_phone',
                    'doctors.official_email', 'doctors.chamber_address', 'doctors.workplace',
                    'doctors.professional_biography', 'doctors.public_contact_approved',
                ]),
            'images' => fn ($images) => $images->where('is_active', true)
                ->where('is_public', true)->where('public_approved', true),
        ]);

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn (Builder $builder) => $builder
                ->where('title', 'like', "%{$search}%")
                ->orWhere('short_description', 'like', "%{$search}%")
                ->orWhere('case_code', 'like', "%{$search}%"));
        }
        if (array_key_exists('featured', $filters) && $filters['featured'] !== null) {
            $filters['featured'] ? $query->featured() : $query->where('is_featured', false);
        }
        if (! empty($filters['doctor_id'])) {
            $query->whereHas('doctors', fn (Builder $doctors) => $doctors
                ->where('doctors.id', (int) $filters['doctor_id'])
                ->where('doctors.is_active', true)
                ->where('doctors.public_profile_approved', true));
        }
        if (! empty($filters['disease_type_id'])) {
            $query->where('public_disease_types_approved', true)
                ->whereHas('patient.diseaseTypes', fn (Builder $diseaseTypes) => $diseaseTypes
                    ->whereKey((int) $filters['disease_type_id'])
                    ->active());
        }

        $sort = $filters['sort'] ?? 'sort_order';
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $query->orderBy(match ($sort) {
            'latest' => 'published_at',
            'oldest' => 'published_at',
            default => 'sort_order',
        }, $sort === 'latest' ? 'desc' : ($sort === 'oldest' ? 'asc' : $direction))
            ->orderBy('id');

        return $query->paginate((int) ($filters['per_page'] ?? 12))->withQueryString();
    }

    public function publicCase(string $slug): TreatmentCase
    {
        return TreatmentCase::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with([
                'patient:id,age,date_of_birth,gender',
                'patient.diseaseTypes' => fn ($diseaseTypes) => $diseaseTypes->active(),
                'doctors' => fn ($doctors) => $doctors->active()->where('public_profile_approved', true),
                'images' => fn ($images) => $images->where('is_active', true)
                    ->where('is_public', true)->where('public_approved', true),
                'documents' => fn ($documents) => $documents->where('is_active', true)
                    ->where('is_public', true)->where('public_approved', true),
            ])
            ->firstOrFail();
    }

    public function approvePublication(TreatmentCase $case, int $userId): void
    {
        if ($case->consent_status !== TreatmentConsentStatus::Consented || $case->consent_at === null) {
            throw ValidationException::withMessages([
                'consent_status' => 'Recorded patient consent is required before publication approval.',
            ]);
        }
        if (! $case->doctors()->where('doctors.is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'doctors' => 'Assign at least one active doctor before publication approval.',
            ]);
        }

        $case->forceFill([
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'publication_approved_by' => $userId,
            'status' => 'published',
            'published_at' => $case->published_at ?? now(),
            'pdf_outdated_at' => filled($case->generated_pdf_path) ? now() : null,
        ])->save();
    }

    public function approvePublicDiseaseTypes(TreatmentCase $case, int $userId): void
    {
        if ($case->consent_status !== TreatmentConsentStatus::Consented || $case->consent_at === null) {
            throw ValidationException::withMessages([
                'consent_status' => 'Recorded patient consent is required before disease types can be approved for public display.',
            ]);
        }

        if (! $case->patient()->whereHas('diseaseTypes', fn (Builder $diseaseTypes) => $diseaseTypes->active())->exists()) {
            throw ValidationException::withMessages([
                'disease_types' => 'Assign at least one active disease type before approving public disease disclosure.',
            ]);
        }

        $case->forceFill([
            'public_disease_types_approved' => true,
            'public_disease_types_approved_at' => now(),
            'public_disease_types_approved_by' => $userId,
        ])->save();
    }

    public function revokePublicDiseaseTypesApproval(TreatmentCase $case): void
    {
        $case->forceFill([
            'public_disease_types_approved' => false,
            'public_disease_types_approved_at' => null,
            'public_disease_types_approved_by' => null,
        ])->save();
    }
}
