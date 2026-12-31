<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Models\TreatmentImage;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicTreatmentCaseApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_case_response_requires_consent_and_hides_private_patient_and_doctor_fields(): void
    {
        Storage::fake('local');
        $patient = Patient::create([
            'full_name' => 'Private Real Name',
            'phone' => '+8801700000000',
            'email' => 'private@example.test',
            'address' => 'Private home address',
            'age' => 46,
            'gender' => 'female',
        ]);
        $doctorOne = Doctor::create([
            'full_name' => 'Public Doctor',
            'qualifications' => 'MBBS',
            'specialty' => 'Medicine',
            'designation' => 'Consultant',
            'official_phone' => '+8801800000000',
            'chamber_address' => 'Public chamber',
            'personal_phone' => '+8801900000000',
            'personal_address' => 'Private doctor address',
            'public_profile_approved' => true,
            'public_contact_approved' => false,
        ]);
        $doctorTwo = Doctor::create([
            'full_name' => 'Second Doctor',
            'public_profile_approved' => true,
            'public_contact_approved' => true,
        ]);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Approved case study',
            'slug' => 'approved-case-study',
            'description' => '<p>Approved case description</p>',
            'diagnosis' => 'Approved diagnosis',
            'status' => 'published',
            'is_active' => true,
            'consent_status' => 'consented',
            'consent_at' => now(),
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'published_at' => now(),
            'public_identity_type' => 'anonymous',
            'publish_patient_age' => false,
            'publish_patient_gender' => false,
        ]);
        $case->doctors()->sync([
            $doctorOne->id => ['role' => 'Lead doctor', 'sort_order' => 1],
            $doctorTwo->id => ['role' => 'Consultant', 'sort_order' => 2],
        ]);
        $publicImagePath = UploadedFile::fake()->image('before.png')->storeAs(
            'treatment-cases/images',
            'public-image.png',
            'local',
        );
        $privateImagePath = UploadedFile::fake()->image('private.png')->storeAs(
            'treatment-cases/images',
            'private-image.png',
            'local',
        );
        $publicImage = TreatmentImage::create([
            'treatment_case_id' => $case->id,
            'file_path' => $publicImagePath,
            'caption' => 'Approved image',
            'image_type' => 'before',
            'is_public' => true,
            'public_approved' => true,
        ]);
        TreatmentImage::create([
            'treatment_case_id' => $case->id,
            'file_path' => $privateImagePath,
            'caption' => 'Private image',
            'is_public' => false,
            'public_approved' => false,
        ]);

        $publicDocumentPath = 'treatment-cases/documents/public-report.pdf';
        Storage::disk('local')->put(
            $publicDocumentPath,
            "%PDF-1.4\nApproved public report\n%%EOF",
        );
        $privateDocumentPath = 'treatment-cases/documents/private-report.pdf';
        Storage::disk('local')->put(
            $privateDocumentPath,
            "%PDF-1.4\nConfidential report\n%%EOF",
        );
        $publicDocument = TreatmentDocument::create([
            'treatment_case_id' => $case->id,
            'title' => 'Approved summary',
            'file_path' => $publicDocumentPath,
            'original_filename' => 'public-report.pdf',
            'document_type' => 'summary',
            'is_public' => true,
            'public_approved' => true,
        ]);
        $privateDocument = TreatmentDocument::create([
            'treatment_case_id' => $case->id,
            'title' => 'Confidential report',
            'file_path' => $privateDocumentPath,
            'original_filename' => 'private-report.pdf',
            'document_type' => 'medical_report',
            'is_public' => false,
            'public_approved' => false,
        ]);
        Storage::disk('local')->put('treatment-cases/pdfs/generated.pdf', "%PDF-1.4\nApproved public case\n%%EOF");
        $case->forceFill([
            'generated_pdf_path' => 'treatment-cases/pdfs/generated.pdf',
            'pdf_generated_at' => now(),
            'pdf_outdated_at' => null,
        ])->save();

        $response = $this->getJson('/api/v1/treatment-cases/approved-case-study')
            ->assertOk()
            ->assertJsonPath('data.patient.display_name', 'Anonymous Patient')
            ->assertJsonPath('data.patient.age', null)
            ->assertJsonPath('data.patient.gender', null)
            ->assertJsonCount(2, 'data.doctors')
            ->assertJsonCount(1, 'data.images')
            ->assertJsonCount(1, 'data.documents')
            ->assertJsonPath('data.pdf.available', true);

        $this->get('/api/v1/treatment-cases/approved-case-study/pdf')->assertOk();
        $this->assertStringNotContainsString('Private Real Name', $response->getContent());
        $this->assertStringNotContainsString('+8801700000000', $response->getContent());
        $this->assertStringNotContainsString('private@example.test', $response->getContent());
        $this->assertStringNotContainsString('Private home address', $response->getContent());
        $this->assertStringNotContainsString('+8801900000000', $response->getContent());
        $this->assertStringNotContainsString('Private doctor address', $response->getContent());
        $this->assertSame(null, data_get($response->json(), 'data.doctors.0.official_phone'));

        $this->getJson(route('public-treatment-images.show', ['image' => $publicImage->id]))->assertOk();
        $this->getJson(route('public-treatment-images.show', ['image' => $publicImage->id + 1]))->assertNotFound();
        $this->get(route('public-treatment-documents.download', ['document' => $publicDocument->id]))->assertOk();
        $this->get(route('public-treatment-documents.download', ['document' => $privateDocument->id]))->assertNotFound();
        $this->getJson('/api/v1/admin/treatment-documents/'.$privateDocument->id)->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get('/api/v1/admin/treatment-documents/'.$privateDocument->id)
            ->assertForbidden();

        $this->seed(RbacSeeder::class);
        $role = Role::findOrCreate('Test Medical Administrator', config('rbac.guard'));
        $role->syncPermissions(Permission::query()->where('guard_name', config('rbac.guard'))->get());
        $user->assignRole($role);
        $this->actingAs($user)
            ->get('/api/v1/admin/treatment-documents/'.$privateDocument->id)
            ->assertOk();
        $this->assertGreaterThanOrEqual(2, AuditLog::query()
            ->whereIn('action', ['treatment_document.public_downloaded', 'treatment_document.private_downloaded'])
            ->count());

        $case->update(['consent_status' => 'revoked']);
        $this->getJson('/api/v1/treatment-cases/approved-case-study')->assertNotFound();
        $this->get('/api/v1/treatment-cases/approved-case-study/pdf')->assertNotFound();
    }

    public function test_patient_alias_age_and_gender_require_independent_approval(): void
    {
        $patient = Patient::create(['full_name' => 'Private Name', 'age' => 28, 'gender' => 'female']);
        $doctor = Doctor::create(['full_name' => 'Approved doctor', 'public_profile_approved' => true]);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Approved identity case',
            'slug' => 'approved-identity-case',
            'status' => 'published',
            'is_active' => true,
            'consent_status' => 'consented',
            'consent_at' => now(),
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'published_at' => now(),
            'public_identity_type' => 'alias',
            'public_display_name' => 'Approved Alias',
            'public_name_approved' => true,
            'publish_patient_age' => true,
            'publish_patient_gender' => false,
        ]);
        $case->doctors()->attach($doctor->id);

        $this->getJson('/api/v1/treatment-cases/approved-identity-case')
            ->assertOk()
            ->assertJsonPath('data.patient.display_name', 'Approved Alias')
            ->assertJsonPath('data.patient.age', 28)
            ->assertJsonPath('data.patient.gender', null);

        $case->update(['public_name_approved' => false, 'publish_patient_age' => false]);
        $this->getJson('/api/v1/treatment-cases/approved-identity-case')
            ->assertOk()
            ->assertJsonPath('data.patient.display_name', 'Anonymous Patient')
            ->assertJsonPath('data.patient.age', null);
    }

    public function test_public_pdf_becomes_unavailable_when_public_case_content_changes(): void
    {
        Storage::fake('local');
        $patient = Patient::create(['full_name' => 'Private Name']);
        $doctor = Doctor::create(['full_name' => 'Approved doctor', 'public_profile_approved' => true]);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Current PDF case',
            'slug' => 'current-pdf-case',
            'description' => 'Approved content',
            'status' => 'published',
            'is_active' => true,
            'consent_status' => 'consented',
            'consent_at' => now(),
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'published_at' => now(),
        ]);
        $case->doctors()->attach($doctor->id);
        Storage::disk('local')->put('treatment-cases/pdfs/current.pdf', "%PDF-1.4\nApproved case\n%%EOF");
        $case->forceFill([
            'generated_pdf_path' => 'treatment-cases/pdfs/current.pdf',
            'pdf_generated_at' => now(),
            'pdf_outdated_at' => null,
        ])->save();

        $this->get('/api/v1/treatment-cases/current-pdf-case/pdf')->assertOk();

        Storage::disk('local')->put('treatment-cases/documents/private.pdf', "%PDF-1.4\nPrivate attachment\n%%EOF");
        TreatmentDocument::create([
            'treatment_case_id' => $case->id,
            'title' => 'Private attachment',
            'file_path' => 'treatment-cases/documents/private.pdf',
            'original_filename' => 'private.pdf',
            'document_type' => 'medical_report',
        ]);
        $this->get('/api/v1/treatment-cases/current-pdf-case/pdf')->assertOk();

        $case->update(['description' => 'Changed public content']);
        $this->get('/api/v1/treatment-cases/current-pdf-case/pdf')->assertNotFound();
    }

    public function test_public_doctor_profile_is_approval_gated(): void
    {
        $doctor = Doctor::create([
            'full_name' => 'Public Doctor',
            'qualifications' => 'MBBS',
            'specialty' => '<p>Internal <strong>Medicine</strong></p>',
            'designation' => '<p>Consultant</p>',
            'official_phone' => '+8801800000000',
            'personal_phone' => '+8801900000000',
            'personal_address' => 'Private address',
            'public_profile_approved' => true,
            'public_contact_approved' => true,
        ]);

        $this->getJson('/api/v1/doctors?specialty=Medicine')
            ->assertOk()
            ->assertJsonPath('data.0.specialty', '<p>Internal <strong>Medicine</strong></p>');

        $this->getJson('/api/v1/doctors/'.$doctor->doctor_code)
            ->assertOk()
            ->assertJsonPath('data.name', 'Public Doctor')
            ->assertJsonPath('data.specialty', '<p>Internal <strong>Medicine</strong></p>')
            ->assertJsonPath('data.designation', '<p>Consultant</p>')
            ->assertJsonPath('data.official_phone', '+8801800000000')
            ->assertJsonMissingPath('data.personal_phone')
            ->assertJsonMissingPath('data.personal_address');

        $doctor->update(['public_profile_approved' => false]);
        $this->getJson('/api/v1/doctors/'.$doctor->doctor_code)->assertNotFound();
    }
}
