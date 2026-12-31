<?php

namespace Tests\Feature;

use App\Filament\Resources\Doctors\Pages\EditDoctor;
use App\Filament\Resources\Doctors\RelationManagers\TreatmentCasesRelationManager;
use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Models\Doctor;
use App\Models\MediaAlbum;
use App\Models\MediaCategory;
use App\Models\MediaVideo;
use App\Models\Patient;
use App\Models\Section;
use App\Models\SectionEntry;
use App\Models\TreatmentCase;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MedicalFilamentResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_doctor_and_treatment_case_filament_pages_render_for_panel_users(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create();
        $medical = Role::findOrCreate('Test Medical Administrator', config('rbac.guard'));
        $medical->syncPermissions(Permission::query()->where('guard_name', config('rbac.guard'))->get());
        $user->assignRole($medical);
        $this->actingAs($user);

        Livewire::test(CreatePatient::class)
            ->set('data.age', 35)
            ->assertSet('data.date_of_birth', fn ($state) => Carbon::parse($state)->toDateString() === today()->subYearsNoOverflow(35)->toDateString())
            ->set('data.date_of_birth', '2000-06-15')
            ->assertSet('data.age', Carbon::parse('2000-06-15')->age)
            ->set('data.date_of_birth', null)
            ->assertSet('data.age', null)
            ->set('data.age', 35)
            ->set('data.age', null)
            ->assertSet('data.date_of_birth', null);

        $this->get('/admin/patients/create')->assertOk();
        $this->get('/admin/doctors/create')->assertOk();
        $this->get('/admin/treatment-cases/create')->assertOk();

        $patient = Patient::create(['full_name' => 'Private patient']);
        $doctor = Doctor::create(['full_name' => 'Case doctor']);
        $case = TreatmentCase::create(['patient_id' => $patient->id, 'title' => 'Case detail']);
        $case->doctors()->attach($doctor->id, ['role' => 'Lead doctor', 'sort_order' => 0]);

        Livewire::test(TreatmentCasesRelationManager::class, [
            'ownerRecord' => $doctor,
            'pageClass' => EditDoctor::class,
        ])->assertCanSeeTableRecords([$case]);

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

    public function test_refer_name_and_dynamic_field_create_buttons_and_forms_are_available(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create();
        $role = Role::findOrCreate('Test Refer Name Administrator', config('rbac.guard'));
        $role->syncPermissions(Permission::query()->where('guard_name', config('rbac.guard'))->get());
        $user->assignRole($role);
        $this->actingAs($user);

        $this->get('/admin/refer-names')
            ->assertOk()
            ->assertSee('Create');
        $this->get('/admin/refer-name-applications')
            ->assertOk()
            ->assertSee('Invite Refer Name');
        $this->get('/admin/refer-names/create')
            ->assertOk()
            ->assertSee('Refer Name information');

        $this->get('/admin/dynamic-field-categories')
            ->assertOk()
            ->assertSee('Create');
        $this->get('/admin/dynamic-field-categories/create')
            ->assertOk()
            ->assertSee('Category');

        $this->get('/admin/dynamic-field-definitions')
            ->assertOk()
            ->assertSee('Create');
        $this->get('/admin/dynamic-field-definitions/create')
            ->assertOk()
            ->assertSee('Field definition');

        $this->get('/admin/dynamic-field-groups')
            ->assertOk()
            ->assertSee('Create');
        $this->get('/admin/dynamic-field-groups/create')
            ->assertOk()
            ->assertSee('Repeatable field group');
    }
}
