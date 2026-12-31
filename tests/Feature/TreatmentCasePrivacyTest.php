<?php

namespace Tests\Feature;

use App\Enums\PublicPatientIdentity;
use App\Enums\TreatmentCaseStatus;
use App\Enums\TreatmentConsentStatus;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\TreatmentCase;
use App\Models\TreatmentImage;
use App\Models\User;
use App\Services\TreatmentCases\TreatmentCaseService;
use App\Services\TreatmentCases\TreatmentImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TreatmentCasePrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_identifiers_are_generated_and_treatment_relationships_support_multiple_doctors(): void
    {
        $patient = Patient::create(['full_name' => 'Private Patient']);
        $firstDoctor = Doctor::create(['full_name' => 'Doctor One']);
        $secondDoctor = Doctor::create(['full_name' => 'Doctor Two']);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Treatment report',
        ]);

        $case->doctors()->sync([
            $firstDoctor->id => ['role' => 'Lead doctor', 'sort_order' => 1],
            $secondDoctor->id => ['role' => 'Consultant', 'sort_order' => 2],
        ]);

        $this->assertStringStartsWith('PAT-', $patient->patient_code);
        $this->assertStringStartsWith('DOC-', $firstDoctor->doctor_code);
        $this->assertStringStartsWith('TC-', $case->case_code);
        $this->assertCount(2, $case->fresh()->doctors);
        $this->assertSame('Lead doctor', $case->fresh()->doctors->first()->pivot->role);
    }

    public function test_case_requires_publication_approval_and_recorded_active_consent(): void
    {
        $patient = Patient::create(['full_name' => 'Private Patient']);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Approved public case',
            'status' => TreatmentCaseStatus::Published,
            'is_active' => true,
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'consent_status' => TreatmentConsentStatus::Consented,
            'consent_at' => now(),
            'published_at' => now(),
        ]);
        $doctor = Doctor::create(['full_name' => 'Approved doctor']);
        $case->doctors()->attach($doctor->id);

        $this->assertTrue(TreatmentCase::query()->publiclyVisible()->whereKey($case->id)->exists());

        $case->update(['consent_status' => TreatmentConsentStatus::Revoked]);

        $this->assertFalse(TreatmentCase::query()->publiclyVisible()->whereKey($case->id)->exists());
        $this->assertFalse($case->fresh()->isPubliclyVisible());
    }

    public function test_publication_approval_requires_consent_and_an_active_doctor(): void
    {
        $patient = Patient::create(['full_name' => 'Private Patient']);
        $case = TreatmentCase::create(['patient_id' => $patient->id, 'title' => 'Approval requirements']);
        $service = app(TreatmentCaseService::class);
        $admin = User::factory()->create();

        try {
            $service->approvePublication($case, $admin->id);
            $this->fail('Publication approval must require recorded consent.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('consent_status', $exception->errors());
        }

        $case->update([
            'consent_status' => TreatmentConsentStatus::Consented,
            'consent_at' => now(),
        ]);
        try {
            $service->approvePublication($case, $admin->id);
            $this->fail('Publication approval must require an active doctor.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('doctors', $exception->errors());
        }

        $case->doctors()->attach(Doctor::create(['full_name' => 'Active doctor'])->id);
        $service->approvePublication($case, $admin->id);

        $this->assertTrue($case->fresh()->publication_approved);
        $this->assertNotNull($case->fresh()->publication_approved_at);
        $this->assertSame($admin->id, $case->fresh()->publication_approved_by);
    }

    public function test_patient_private_fields_are_not_serialized_and_public_identity_defaults_anonymous(): void
    {
        $patient = Patient::create([
            'full_name' => 'Confidential Person',
            'phone' => '+8801000000000',
            'address' => 'Private address',
            'medical_history' => 'Confidential history',
        ]);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Privacy test',
        ]);

        $this->assertSame(PublicPatientIdentity::Anonymous, $case->fresh()->public_identity_type);
        $this->assertArrayNotHasKey('phone', $patient->toArray());
        $this->assertArrayNotHasKey('address', $patient->toArray());
        $this->assertArrayNotHasKey('medical_history', $patient->toArray());
    }

    public function test_doctor_assignments_reject_duplicates_and_sync_roles_and_removals(): void
    {
        $patient = Patient::create(['full_name' => 'Private Patient']);
        $firstDoctor = Doctor::create(['full_name' => 'Doctor One']);
        $secondDoctor = Doctor::create(['full_name' => 'Doctor Two']);
        $case = TreatmentCase::create(['patient_id' => $patient->id, 'title' => 'Team case']);
        $service = app(\App\Services\TreatmentCases\TreatmentCaseService::class);

        try {
            $service->synchronizeDoctors($case, [
                ['doctor_id' => $firstDoctor->id],
                ['doctor_id' => $firstDoctor->id],
            ]);
            $this->fail('Duplicate doctor assignments should be rejected.');
        } catch (ValidationException) {
            $this->assertCount(0, $case->doctors);
        }

        $service->synchronizeDoctors($case, [
            ['doctor_id' => $firstDoctor->id, 'role' => 'Lead'],
            ['doctor_id' => $secondDoctor->id, 'role' => 'Consultant'],
        ]);
        $service->synchronizeDoctors($case, [
            ['doctor_id' => $secondDoctor->id, 'role' => 'Lead'],
        ]);

        $this->assertCount(1, $case->fresh()->doctors);
        $this->assertSame($secondDoctor->id, $case->fresh()->doctors->first()->id);
        $this->assertSame('Lead', $case->fresh()->doctors->first()->pivot->role);
    }

    public function test_treatment_images_can_be_uploaded_as_a_batch_with_shared_metadata(): void
    {
        Storage::fake('local');

        $patient = Patient::create(['full_name' => 'Private Patient']);
        $case = TreatmentCase::create(['patient_id' => $patient->id, 'title' => 'Image batch case']);
        $case->forceFill(['generated_pdf_path' => 'treatment-cases/pdfs/current.pdf'])->saveQuietly();

        $firstImage = UploadedFile::fake()->image('first.jpg', 24, 24)
            ->storeAs('treatment-cases/images', 'first.jpg', 'local');
        $secondImage = UploadedFile::fake()->image('second.jpg', 24, 24)
            ->storeAs('treatment-cases/images', 'second.jpg', 'local');
        $service = app(TreatmentImageService::class);
        $metadata = [
            'image_type' => 'after',
            'caption' => '<p>Shared caption</p>',
            'description' => '<p>Shared description</p>',
            'is_active' => true,
            'is_public' => true,
            'public_approved' => true,
        ];

        $service->synchronize($case, [$firstImage, $secondImage], $metadata);

        $this->assertDatabaseCount('treatment_images', 2);
        $this->assertDatabaseHas('treatment_images', [
            'file_path' => $firstImage,
            'caption' => '<p>Shared caption</p>',
            'description' => '<p>Shared description</p>',
            'sort_order' => 0,
            'is_public' => true,
            'public_approved' => true,
        ]);
        $this->assertDatabaseHas('treatment_images', [
            'file_path' => $secondImage,
            'caption' => '<p>Shared caption</p>',
            'sort_order' => 1,
        ]);

        $service->synchronize($case, [$secondImage], [
            ...$metadata,
            'caption' => '<p>Updated shared caption</p>',
        ]);

        $this->assertSoftDeleted('treatment_images', ['file_path' => $firstImage]);
        $this->assertDatabaseHas('treatment_images', [
            'file_path' => $secondImage,
            'caption' => '<p>Updated shared caption</p>',
            'sort_order' => 0,
        ]);
        $this->assertNotNull($case->fresh()->pdf_outdated_at);
        $this->assertCount(1, $case->fresh()->images);
    }
}
