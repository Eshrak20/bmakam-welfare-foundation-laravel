<?php

namespace Tests\Feature;

use App\Filament\Resources\DiseaseTypes\Pages\CreateDiseaseType;
use App\Filament\Resources\DiseaseTypes\Pages\EditDiseaseType;
use App\Filament\Resources\DiseaseTypes\Pages\ViewDiseaseType;
use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\Pages\EditPatient;
use App\Filament\Resources\TreatmentCases\Pages\EditTreatmentCase;
use App\Models\DiseaseType;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\ReferName;
use App\Models\TreatmentCase;
use App\Models\User;
use App\Services\PatientDiseaseTypeService;
use App\Services\PatientReferNameAssignmentService;
use App\Services\TreatmentCases\TreatmentCaseService;
use Database\Seeders\DiseaseTypeSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DiseaseTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_admin_can_create_and_update_disease_types_in_filament(): void
    {
        $user = $this->userWithPermissions([
            'admin.access',
            'disease_types.view',
            'disease_types.create',
            'disease_types.update',
            'disease_types.delete',
        ]);
        $this->actingAs($user);

        Livewire::test(CreateDiseaseType::class)
            ->fillForm([
                'name_en' => 'Diabetes',
                'name_bn' => 'ডায়াবেটিস',
                'name_ar' => 'السكري',
                'slug' => 'diabetes',
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoErrors();

        $diseaseType = DiseaseType::query()->where('slug', 'diabetes')->firstOrFail();
        $this->assertDatabaseHas('disease_types', [
            'id' => $diseaseType->id,
            'name_en' => 'Diabetes',
            'name_bn' => 'ডায়াবেটিস',
        ]);

        Livewire::test(EditDiseaseType::class, ['record' => $diseaseType->getKey()])
            ->fillForm([
                'name_en' => 'Diabetes mellitus',
                'name_bn' => 'ডায়াবেটিস',
                'name_ar' => 'السكري',
                'slug' => 'diabetes-mellitus',
                'sort_order' => 20,
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('disease_types', [
            'id' => $diseaseType->id,
            'name_en' => 'Diabetes mellitus',
            'slug' => 'diabetes-mellitus',
            'is_active' => false,
        ]);

        Livewire::test(ViewDiseaseType::class, ['record' => $diseaseType->getKey()])
            ->assertSee('Diabetes mellitus')
            ->assertSee('السكري');
    }

    public function test_disease_type_permissions_require_admin_access_and_resource_permissions(): void
    {
        $diseaseType = DiseaseType::create([
            'name_en' => 'Asthma',
            'name_bn' => 'হাঁপানি',
            'name_ar' => 'الربو',
            'slug' => 'asthma',
        ]);
        $adminWithoutDiseasePermissions = $this->userWithPermissions(['admin.access'], 'Test Limited Admin');
        $roleWithDiseasePermissionsOnly = $this->userWithPermissions([
            'disease_types.view',
            'disease_types.create',
            'disease_types.update',
        ], 'Test Non Admin Disease Manager');

        $this->assertFalse($adminWithoutDiseasePermissions->can('viewAny', DiseaseType::class));
        $this->assertFalse($adminWithoutDiseasePermissions->can('update', $diseaseType));
        $this->assertFalse($roleWithDiseasePermissionsOnly->can('viewAny', DiseaseType::class));
        $this->assertFalse($roleWithDiseasePermissionsOnly->can('create', DiseaseType::class));
    }

    public function test_patient_disease_types_are_many_to_many_unique_and_inactive_assignments_are_preserved(): void
    {
        $diabetes = DiseaseType::create([
            'name_en' => 'Diabetes',
            'name_bn' => 'ডায়াবেটিস',
            'name_ar' => 'السكري',
            'slug' => 'diabetes',
        ]);
        $asthma = DiseaseType::create([
            'name_en' => 'Asthma',
            'name_bn' => 'হাঁপানি',
            'name_ar' => 'الربو',
            'slug' => 'asthma',
        ]);
        $firstPatient = Patient::create(['full_name' => 'First patient']);
        $secondPatient = Patient::create(['full_name' => 'Second patient']);
        $newPatient = Patient::create(['full_name' => 'New patient']);
        $service = app(PatientDiseaseTypeService::class);

        $service->sync($firstPatient, [$diabetes->id, $diabetes->id, $asthma->id]);
        $service->sync($secondPatient, [$diabetes->id]);

        $this->assertCount(2, $firstPatient->fresh()->diseaseTypes);
        $this->assertCount(2, $diabetes->fresh()->patients);
        $this->assertDatabaseCount('disease_type_patient', 3);

        $diabetes->update(['is_active' => false]);
        $service->sync($firstPatient, [$diabetes->id, $asthma->id]);
        $this->assertDatabaseHas('disease_type_patient', [
            'patient_id' => $firstPatient->id,
            'disease_type_id' => $diabetes->id,
        ]);

        try {
            $diabetes->delete();
            $this->fail('A disease type assigned to patients was deleted.');
        } catch (LogicException $exception) {
            $this->assertSame(
                'A disease type assigned to patients cannot be deleted. Deactivate it instead.',
                $exception->getMessage(),
            );
        }

        try {
            $service->sync($newPatient, [$diabetes->id]);
            $this->fail('An inactive disease type was assigned to a new patient.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('disease_type_ids', $exception->errors());
        }
    }

    public function test_patient_filament_form_saves_diseases_and_keeps_existing_inactive_diseases_visible(): void
    {
        $user = $this->userWithPermissions([
            'admin.access',
            'patients.view',
            'patients.create',
            'patients.update',
            'patients.view_all',
        ]);
        $active = DiseaseType::create([
            'name_en' => 'Diabetes',
            'name_bn' => 'ডায়াবেটিস',
            'name_ar' => 'السكري',
            'slug' => 'diabetes',
        ]);
        $inactive = DiseaseType::create([
            'name_en' => 'Asthma',
            'name_bn' => 'হাঁপানি',
            'name_ar' => 'الربو',
            'slug' => 'asthma',
            'is_active' => false,
        ]);
        $this->actingAs($user);

        Livewire::test(CreatePatient::class)
            ->fillForm([
                'full_name' => 'Patient with inactive disease',
                'diseaseTypes' => [$inactive->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['diseaseTypes']);

        $this->assertDatabaseMissing('patients', ['full_name' => 'Patient with inactive disease']);

        Livewire::test(CreatePatient::class)
            ->fillForm([
                'full_name' => 'Patient with diseases',
                'diseaseTypes' => [$active->id],
            ])
            ->call('create')
            ->assertHasNoErrors();

        $patient = Patient::query()->where('full_name', 'Patient with diseases')->firstOrFail();
        $this->assertDatabaseHas('disease_type_patient', [
            'patient_id' => $patient->id,
            'disease_type_id' => $active->id,
        ]);

        $patient->diseaseTypes()->attach($inactive->id);
        Livewire::test(EditPatient::class, ['record' => $patient->getKey()])
            ->fillForm(['diseaseTypes' => [$active->id, $inactive->id]])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('disease_type_patient', [
            'patient_id' => $patient->id,
            'disease_type_id' => $inactive->id,
        ]);
        $this->get('/admin/patients/'.$patient->id)
            ->assertOk()
            ->assertSee('Diabetes')
            ->assertSee('Asthma');
    }

    public function test_private_patient_api_returns_disease_types_and_accepts_registration_and_update_ids(): void
    {
        $user = $this->userWithPermissions([
            'patients.view',
            'patients.view_all',
            'patients.create',
            'patients.update',
        ]);
        $diabetes = DiseaseType::create([
            'name_en' => 'Diabetes',
            'name_bn' => 'ডায়াবেটিস',
            'name_ar' => 'السكري',
            'slug' => 'diabetes',
            'sort_order' => 10,
        ]);
        $asthma = DiseaseType::create([
            'name_en' => 'Asthma',
            'name_bn' => 'হাঁপানি',
            'name_ar' => 'الربو',
            'slug' => 'asthma',
            'sort_order' => 20,
        ]);
        $this->actingAs($user);

        $created = $this->postJson('/api/v1/admin/patients', [
            'full_name' => 'Private API patient',
            'disease_type_ids' => [$diabetes->id, $asthma->id],
        ])->assertCreated()
            ->assertJsonPath('data.disease_types.0.name', 'Diabetes')
            ->assertJsonPath('data.disease_types.0.name_bn', 'ডায়াবেটিস')
            ->assertJsonPath('data.disease_types.0.name_ar', 'السكري');

        $patientId = $created->json('data.id');

        $this->getJson('/api/v1/admin/patients')
            ->assertOk()
            ->assertJsonPath('data.0.id', $patientId)
            ->assertJsonCount(2, 'data.0.disease_types');
        $this->getJson('/api/v1/admin/patients/'.$patientId)
            ->assertOk()
            ->assertJsonCount(2, 'data.disease_types');

        $this->patchJson('/api/v1/admin/patients/'.$patientId, [
            'disease_type_ids' => [$asthma->id],
        ])->assertOk()
            ->assertJsonCount(1, 'data.disease_types')
            ->assertJsonPath('data.disease_types.0.slug', 'asthma');

        $this->assertDatabaseCount('disease_type_patient', 1);
    }

    public function test_private_treatment_case_api_includes_diseases_and_supports_disease_filtering(): void
    {
        $user = $this->userWithPermissions([
            'admin.access',
            'disease_types.view',
            'treatment_cases.view',
        ]);
        $diabetes = DiseaseType::create([
            'name_en' => 'Diabetes',
            'name_bn' => 'ডায়াবেটিস',
            'name_ar' => 'السكري',
            'slug' => 'diabetes',
        ]);
        $asthma = DiseaseType::create([
            'name_en' => 'Asthma',
            'name_bn' => 'হাঁপানি',
            'name_ar' => 'الربو',
            'slug' => 'asthma',
        ]);
        $patient = Patient::create(['full_name' => 'Admin API patient']);
        $patient->diseaseTypes()->attach($diabetes->id);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Admin disease case',
            'slug' => 'admin-disease-case',
        ]);
        $this->actingAs($user);

        $this->getJson('/api/v1/admin/treatment-cases')
            ->assertOk()
            ->assertJsonPath('data.0.patient.disease_types.0.name', 'Diabetes');
        $this->getJson('/api/v1/admin/treatment-cases/'.$case->id)
            ->assertOk()
            ->assertJsonPath('data.patient.disease_types.0.slug', 'diabetes');
        $this->getJson('/api/v1/admin/treatment-cases?disease_type_id='.$diabetes->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $case->id);
        $this->getJson('/api/v1/admin/treatment-cases?disease_type_id='.$asthma->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/admin/disease-types')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['name' => 'Diabetes']);
    }

    public function test_patient_api_rejects_nonexistent_and_inactive_new_disease_types(): void
    {
        $user = $this->userWithPermissions(['patients.create', 'patients.view']);
        $inactive = DiseaseType::create([
            'name_en' => 'Inactive disease',
            'name_bn' => 'নিষ্ক্রিয় রোগ',
            'name_ar' => 'مرض غير نشط',
            'slug' => 'inactive-disease',
            'is_active' => false,
        ]);
        $this->actingAs($user);

        $this->postJson('/api/v1/admin/patients', [
            'full_name' => 'Invalid patient',
            'disease_type_ids' => [999999],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('disease_type_ids.0');

        $this->postJson('/api/v1/admin/patients', [
            'full_name' => 'Inactive type patient',
            'disease_type_ids' => [$inactive->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('disease_type_ids');

        $this->assertDatabaseMissing('patients', ['full_name' => 'Inactive type patient']);
    }

    public function test_refer_names_can_only_view_and_change_diseases_for_assigned_patients(): void
    {
        $referNameUser = User::factory()->create();
        $this->userWithPermissions([
            'admin.access',
            'patients.view',
            'patients.view_assigned',
            'patients.update',
        ], 'Test Assigned Refer Name', $referNameUser);
        $referName = ReferName::create([
            'user_id' => $referNameUser->id,
            'first_name' => 'Assigned',
            'last_name' => 'Refer',
            'full_name' => 'Assigned Refer',
            'email' => $referNameUser->email,
            'account_status' => 'active',
        ]);
        $assignedPatient = Patient::create(['full_name' => 'Assigned patient']);
        $unrelatedPatient = Patient::create(['full_name' => 'Unrelated patient']);
        $diseaseType = DiseaseType::create([
            'name_en' => 'Diabetes',
            'name_bn' => 'ডায়াবেটিস',
            'name_ar' => 'السكري',
            'slug' => 'diabetes',
        ]);
        app(PatientReferNameAssignmentService::class)->assign(
            $assignedPatient,
            $referName,
            User::factory()->create(),
        );
        $this->actingAs($referNameUser);

        $this->getJson('/api/v1/admin/patients')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assignedPatient->id);

        $this->get('/admin/patients/'.$unrelatedPatient->id.'/edit')
            ->assertNotFound();

        $this->patchJson('/api/v1/admin/patients/'.$unrelatedPatient->id, [
            'disease_type_ids' => [$diseaseType->id],
        ])->assertForbidden();

        $this->patchJson('/api/v1/admin/patients/'.$assignedPatient->id, [
            'disease_type_ids' => [$diseaseType->id],
        ])->assertOk()
            ->assertJsonPath('data.disease_types.0.slug', 'diabetes');
    }

    public function test_public_disease_disclosure_requires_the_case_approval_permission(): void
    {
        $patient = Patient::create(['full_name' => 'Disclosure approval patient']);
        $diseaseType = DiseaseType::create([
            'name_en' => 'Diabetes',
            'name_bn' => 'ডায়াবেটিস',
            'name_ar' => 'السكري',
            'slug' => 'diabetes',
        ]);
        $patient->diseaseTypes()->attach($diseaseType->id);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Disclosure approval case',
            'slug' => 'disclosure-approval-case',
            'consent_status' => 'consented',
            'consent_at' => now(),
        ]);
        $caseEditor = $this->userWithPermissions([
            'admin.access',
            'treatment_cases.view',
            'treatment_cases.update',
        ], 'Test Case Editor');

        $this->actingAs($caseEditor);
        Livewire::test(EditTreatmentCase::class, ['record' => $case->getKey()])
            ->assertActionHidden('approvePublicDiseaseTypes');
        $this->assertFalse($case->fresh()->public_disease_types_approved);

        $approver = $this->userWithPermissions([
            'admin.access',
            'treatment_cases.view',
            'treatment_cases.update',
            'treatment_cases.approve_publication',
        ], 'Test Case Approver');
        $this->actingAs($approver);
        Livewire::test(EditTreatmentCase::class, ['record' => $case->getKey()])
            ->assertActionVisible('approvePublicDiseaseTypes')
            ->callAction('approvePublicDiseaseTypes')
            ->assertHasNoErrors();

        $this->assertTrue($case->fresh()->public_disease_types_approved);
    }

    public function test_public_treatment_case_diseases_are_approval_gated_and_filterable(): void
    {
        $patient = Patient::create(['full_name' => 'Private patient']);
        $diseaseType = DiseaseType::create([
            'name_en' => 'Highly Confidential Disease',
            'name_bn' => 'গোপন রোগ',
            'name_ar' => 'مرض سري',
            'slug' => 'highly-confidential-disease',
        ]);
        $inactiveDiseaseType = DiseaseType::create([
            'name_en' => 'Inactive disease',
            'name_bn' => 'নিষ্ক্রিয় রোগ',
            'name_ar' => 'مرض غير نشط',
            'slug' => 'inactive-public-filter-disease',
            'is_active' => false,
        ]);
        $patient->diseaseTypes()->attach($diseaseType->id);
        $doctor = Doctor::create([
            'full_name' => 'Approved doctor',
            'public_profile_approved' => true,
        ]);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Private disease case',
            'slug' => 'private-disease-case',
            'status' => 'published',
            'is_active' => true,
            'consent_status' => 'consented',
            'consent_at' => now(),
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'published_at' => now(),
        ]);
        $case->doctors()->attach($doctor->id);

        $this->getJson('/api/v1/treatment-cases/private-disease-case')
            ->assertOk()
            ->assertJsonPath('data.patient.disease_types', []);
        $this->getJson('/api/v1/disease-types')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/treatment-cases?disease_type_id='.$diseaseType->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/treatment-cases?disease_type_id='.$inactiveDiseaseType->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('disease_type_id');

        $approver = User::factory()->create();
        app(TreatmentCaseService::class)->approvePublicDiseaseTypes($case, $approver->id);

        $response = $this->getJson('/api/v1/treatment-cases/private-disease-case')
            ->assertOk()
            ->assertJsonPath('data.patient.disease_types.0.name', 'Highly Confidential Disease');
        $this->assertStringContainsString('Highly Confidential Disease', $response->getContent());
        $this->getJson('/api/v1/disease-types')
            ->assertOk()
            ->assertJsonPath('data.0.id', $diseaseType->id);
        $this->getJson('/api/v1/treatment-cases?disease_type_id='.$diseaseType->id)
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'private-disease-case')
            ->assertJsonPath('data.0.patient.disease_types.0.name', 'Highly Confidential Disease');

        $secondDiseaseType = DiseaseType::create([
            'name_en' => 'Asthma',
            'name_bn' => 'হাঁপানি',
            'name_ar' => 'الربو',
            'slug' => 'asthma',
        ]);
        $patient->diseaseTypes()->attach($secondDiseaseType->id);
        $this->assertFalse($case->fresh()->public_disease_types_approved);
        $this->getJson('/api/v1/treatment-cases/private-disease-case')
            ->assertOk()
            ->assertJsonPath('data.patient.disease_types', []);

        app(TreatmentCaseService::class)->approvePublicDiseaseTypes($case->fresh(), $approver->id);
        $case->refresh()->update(['consent_status' => 'revoked']);
        $this->assertFalse($case->fresh()->public_disease_types_approved);
        $this->getJson('/api/v1/treatment-cases/private-disease-case')->assertNotFound();
    }

    public function test_disease_type_seeder_is_idempotent_and_preserves_admin_changes(): void
    {
        $this->seed(DiseaseTypeSeeder::class);
        $diabetes = DiseaseType::query()->where('slug', 'diabetes')->firstOrFail();
        $diabetes->update(['name_en' => 'Local diabetes label', 'is_active' => false]);

        $this->seed(DiseaseTypeSeeder::class);

        $this->assertDatabaseCount('disease_types', 15);
        $this->assertDatabaseHas('disease_types', [
            'id' => $diabetes->id,
            'name_en' => 'Local diabetes label',
            'is_active' => false,
        ]);
    }

    private function userWithPermissions(array $permissions, string $roleName = 'Test Disease Type Admin', ?User $user = null): User
    {
        $user ??= User::factory()->create();
        $role = Role::findOrCreate($roleName, config('rbac.guard'));
        $role->syncPermissions(
            Permission::query()
                ->where('guard_name', config('rbac.guard'))
                ->whereIn('name', $permissions)
                ->get(),
        );
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
