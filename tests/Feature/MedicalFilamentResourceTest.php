<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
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

        $this->get('/admin/patients/'.$patient->id.'/edit')->assertOk();
        $this->get('/admin/doctors/'.$doctor->id.'/edit')->assertOk();
        $this->get('/admin/treatment-cases/'.$case->id.'/edit')->assertOk();
    }
}
