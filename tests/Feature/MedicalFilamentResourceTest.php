<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MediaAlbum;
use App\Models\MediaCategory;
use App\Models\MediaVideo;
use App\Models\Patient;
use App\Models\Section;
use App\Models\SectionEntry;
use App\Models\TreatmentCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicalFilamentResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_doctor_and_treatment_case_filament_pages_render_for_panel_users(): void
    {
        $this->actingAs(User::factory()->create(['medical_records_access' => true]));

        $this->get('/admin/patients/create')->assertOk();
        $this->get('/admin/doctors/create')->assertOk();
        $this->get('/admin/treatment-cases/create')->assertOk();

        $patient = Patient::create(['full_name' => 'Private patient']);
        $doctor = Doctor::create(['full_name' => 'Case doctor']);
        $case = TreatmentCase::create(['patient_id' => $patient->id, 'title' => 'Case detail']);
        $case->doctors()->attach($doctor->id, ['role' => 'Lead doctor', 'sort_order' => 0]);

        $category = MediaCategory::create([
            'name_en' => 'Community',
            'name_bn' => 'কমিউনিটি',
            'slug' => 'community',
        ]);
        $section = Section::create(['title_en' => 'Programs', 'slug' => 'programs']);
        SectionEntry::create([
            'section_id' => $section->id,
            'media_category_id' => $category->id,
            'title_en' => 'Community support',
        ]);
        MediaAlbum::create(['category_id' => $category->id, 'title_en' => 'Community event']);
        MediaVideo::create(['category_id' => $category->id, 'title_en' => 'Community video']);

        $this->get('/admin/patients/'.$patient->id.'/edit')->assertOk();
        $this->get('/admin/doctors/'.$doctor->id.'/edit')->assertOk();
        $this->get('/admin/treatment-cases/'.$case->id.'/edit')->assertOk();

        $this->get('/admin/patients')->assertOk()->assertSee('Clone');
        $this->get('/admin/doctors')->assertOk()->assertSee('Clone');
        $this->get('/admin/treatment-cases')->assertOk()->assertSee('Clone');
        $this->get('/admin/section-entries')->assertOk()->assertSee('Clone');
        $this->get('/admin/media-albums')->assertOk()->assertSee('Clone');
        $this->get('/admin/media-videos')->assertOk()->assertSee('Clone');
    }
}
