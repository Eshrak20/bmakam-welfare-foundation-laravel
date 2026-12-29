<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Models\TreatmentImage;
use App\Services\TreatmentCases\TreatmentCasePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class TreatmentCasePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_and_serves_a_pdf_using_only_approved_public_content(): void
    {
        Storage::fake('local');
        $patient = Patient::create([
            'full_name' => 'Private Patient Full Name',
            'phone' => 'PRIVATE-PATIENT-PHONE',
            'age' => 42,
            'gender' => 'female',
            'medical_history' => 'PRIVATE-MEDICAL-HISTORY',
        ]);
        $doctor = Doctor::create([
            'full_name' => 'Approved Public Doctor',
            'qualifications' => 'MBBS',
            'specialty' => 'Medicine',
            'official_phone' => 'PRIVATE-OFFICIAL-PHONE',
            'personal_phone' => 'PRIVATE-PERSONAL-PHONE',
            'personal_address' => 'PRIVATE-DOCTOR-ADDRESS',
            'public_profile_approved' => true,
            'public_contact_approved' => false,
        ]);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Public Case Study',
            'slug' => 'public-case-study-pdf',
            'description' => '<p>PUBLIC-CASE-DESCRIPTION</p>',
            'diagnosis' => 'PUBLIC-DIAGNOSIS',
            'consent_notes' => 'PRIVATE-CONSENT-NOTES',
            'status' => 'published',
            'is_active' => true,
            'consent_status' => 'consented',
            'consent_at' => now(),
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'published_at' => now(),
            'public_identity_type' => 'alias',
            'public_display_name' => 'Approved Patient Alias',
            'public_name_approved' => true,
            'publish_patient_age' => true,
            'publish_patient_gender' => false,
        ]);
        $case->doctors()->attach($doctor->id, ['role' => 'Lead doctor']);
        $imagePath = UploadedFile::fake()->image('approved-treatment.jpg', 24, 24)
            ->storeAs('treatment-cases/images', 'approved-treatment.jpg', 'local');
        TreatmentImage::create([
            'treatment_case_id' => $case->id,
            'file_path' => $imagePath,
            'caption' => 'Approved public image',
            'image_type' => 'after',
            'is_public' => true,
            'public_approved' => true,
        ]);
        $documentPath = 'treatment-cases/documents/approved-supporting-report.pdf';
        Storage::disk('local')->put($documentPath, "%PDF-1.4\nSUPPORTING-PDF-CONTENT\n%%EOF");
        TreatmentDocument::create([
            'treatment_case_id' => $case->id,
            'title' => 'SUPPORTING-PDF-TITLE',
            'file_path' => $documentPath,
            'original_filename' => 'supporting-report.pdf',
            'document_type' => 'summary',
            'is_public' => true,
            'public_approved' => true,
        ]);

        $case->load([
            'patient',
            'doctors' => fn ($query) => $query->where('is_active', true)->where('public_profile_approved', true),
            'images' => fn ($query) => $query->where('is_active', true)
                ->where('is_public', true)->where('public_approved', true),
        ]);
        $html = view('pdf.treatment-case', ['case' => $case])->render();
        foreach ([
            'PRIVATE-PATIENT-PHONE',
            'Private Patient Full Name',
            'PRIVATE-MEDICAL-HISTORY',
            'PRIVATE-CONSENT-NOTES',
            'PRIVATE-OFFICIAL-PHONE',
            'PRIVATE-PERSONAL-PHONE',
            'PRIVATE-DOCTOR-ADDRESS',
            'SUPPORTING-PDF-TITLE',
            'SUPPORTING-PDF-CONTENT',
        ] as $privateValue) {
            $this->assertStringNotContainsString($privateValue, $html);
        }
        $this->assertStringContainsString('Approved Patient Alias', $html);
        $this->assertStringContainsString('PUBLIC-CASE-DESCRIPTION', $html);

        $path = app(TreatmentCasePdfService::class)->generate($case->fresh());
        $this->assertTrue(Storage::disk('local')->exists($path));
        $pdf = Storage::disk('local')->get($path);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf);
        $this->assertPdfTextContainsOnlyApprovedContent($pdf, 'PUBLIC-CASE-DESCRIPTION');
        $this->assertNotNull($case->fresh()->pdf_generated_at);
        $this->assertNull($case->fresh()->pdf_outdated_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'treatment_case.pdf_generated']);

        $this->get('/api/v1/treatment-cases/public-case-study-pdf/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $case->fresh()->update(['description' => '<p>REGENERATED-PUBLIC-CONTENT</p>']);
        $this->get('/api/v1/treatment-cases/public-case-study-pdf/pdf')->assertNotFound();

        $regeneratedPath = app(TreatmentCasePdfService::class)->generate($case->fresh());
        $this->assertNotSame($path, $regeneratedPath);
        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertTrue(Storage::disk('local')->exists($regeneratedPath));
        $this->assertPdfTextContainsOnlyApprovedContent(
            Storage::disk('local')->get($regeneratedPath),
            'REGENERATED-PUBLIC-CONTENT',
        );
        $this->assertSame(2, AuditLog::query()->where('action', 'treatment_case.pdf_generated')->count());
        $this->get('/api/v1/treatment-cases/public-case-study-pdf/pdf')->assertOk();

        $case->fresh()->update(['consent_status' => 'revoked']);
        $this->get('/api/v1/treatment-cases/public-case-study-pdf/pdf')->assertNotFound();
    }

    private function assertPdfTextContainsOnlyApprovedContent(string $pdf, string $expectedContent): void
    {
        $pdftotext = (new ExecutableFinder())->find('pdftotext');
        if ($pdftotext === null) {
            return;
        }

        $pdfPath = tempnam(sys_get_temp_dir(), 'treatment-case-pdf-');
        if ($pdfPath === false) {
            $this->fail('Unable to allocate a temporary PDF test file.');
        }
        $textPath = $pdfPath.'.txt';

        try {
            file_put_contents($pdfPath, $pdf);
            (new Process([$pdftotext, '-layout', $pdfPath, $textPath]))->mustRun();
            $text = file_get_contents($textPath);
            $this->assertIsString($text);
            $this->assertStringContainsString('Approved Patient Alias', $text);
            $this->assertStringContainsString($expectedContent, $text);
            foreach ([
                'Private Patient Full Name',
                'PRIVATE-PATIENT-PHONE',
                'PRIVATE-MEDICAL-HISTORY',
                'PRIVATE-CONSENT-NOTES',
                'PRIVATE-OFFICIAL-PHONE',
                'PRIVATE-PERSONAL-PHONE',
                'PRIVATE-DOCTOR-ADDRESS',
                'SUPPORTING-PDF-TITLE',
                'SUPPORTING-PDF-CONTENT',
            ] as $privateValue) {
                $this->assertStringNotContainsString($privateValue, $text);
            }
        } finally {
            if (is_file($pdfPath)) {
                unlink($pdfPath);
            }
            if (is_file($textPath)) {
                unlink($textPath);
            }
        }
    }
}
