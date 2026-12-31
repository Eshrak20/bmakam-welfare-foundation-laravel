<?php

namespace Tests\Feature;

use App\Filament\Auth\ReferNameRegistration;
use App\Filament\Widgets\DonationStatsOverview;
use App\Filament\Widgets\InboxStatsOverview;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\ReferName;
use App\Models\ReferNameApplication;
use App\Models\TreatmentCase;
use App\Models\User;
use App\Notifications\ReferNameActivationNotification;
use App\Services\PatientReferNameAssignmentService;
use App\Services\ReferNameActivationService;
use App\Services\ReferNameApplicationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ReferNameManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_refer_name_registration_uses_filament_and_application_stays_pending(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('/admin/register');
        $this->get('/admin/register')
            ->assertOk()
            ->assertSee('Apply to become a Refer Name');

        $application = app(ReferNameApplicationService::class)->submit([
            'first_name' => 'Ayesha',
            'last_name' => 'Rahman',
            'email' => 'ayesha@example.test',
            'phone' => '+8801700000000',
        ]);

        $this->assertDatabaseHas('refer_name_applications', [
            'id' => $application->id,
            'email' => 'ayesha@example.test',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'ayesha@example.test']);

        $postRoutes = collect(app('router')->getRoutes()->getRoutesByMethod()['POST'] ?? []);
        $this->assertFalse($postRoutes->contains(
            fn ($route): bool => str_contains($route->uri(), 'refer-name'),
        ));
    }

    public function test_filament_registration_submits_without_creating_a_user(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ReferNameRegistration::class)
            ->set('data.first_name', 'Ayesha')
            ->set('data.last_name', 'Rahman')
            ->set('data.email', 'filament-signup@example.test')
            ->set('data.phone', '+8801700000000')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect('/admin/login');

        $this->assertDatabaseHas('refer_name_applications', [
            'email' => 'filament-signup@example.test',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'filament-signup@example.test']);
    }

    public function test_approval_emails_filament_activation_link_and_activation_creates_panel_user(): void
    {
        Notification::fake();
        $reviewer = User::factory()->create();
        $application = ReferNameApplication::create([
            'first_name' => 'Ayesha',
            'last_name' => 'Rahman',
            'email' => 'approved@example.test',
            'status' => 'pending',
        ]);

        $referName = app(ReferNameApplicationService::class)->approve($application, $reviewer);

        Notification::assertSentOnDemand(
            ReferNameActivationNotification::class,
            fn (ReferNameActivationNotification $notification): bool => str_contains(
                $notification->url,
                '/admin/register?activation_token=',
            ),
        );
        $this->assertDatabaseMissing('users', ['email' => 'approved@example.test']);

        $activationToken = 'single-use-test-token';
        $referName->forceFill([
            'activation_token_hash' => hash('sha256', $activationToken),
            'activation_expires_at' => now()->addDay(),
        ])->save();
        $this->get('/admin/register?activation_token='.$activationToken)
            ->assertOk()
            ->assertSee('Set your password')
            ->assertSee('Create password');

        $activated = app(ReferNameActivationService::class)->activate($activationToken, 'Str0ng-Password-1234');
        $user = $activated->user;
        $this->assertNotNull($user);
        $this->assertTrue($user->canAccessPanel(filament()->getPanel('admin')));
        $this->assertDatabaseHas('refer_name_account_statuses', [
            'refer_name_id' => $activated->id,
            'new_status' => 'active',
        ]);
    }

    public function test_inactive_refer_name_cannot_access_filament_panel(): void
    {
        $user = User::factory()->create();
        ReferName::create([
            'user_id' => $user->id,
            'first_name' => 'Ayesha',
            'last_name' => 'Rahman',
            'full_name' => 'Ayesha Rahman',
            'email' => $user->email,
            'account_status' => 'inactive',
        ]);

        $this->assertFalse($user->fresh()->canAccessPanel(filament()->getPanel('admin')));
        $this->actingAs($user->fresh());
        $this->assertFalse(DonationStatsOverview::canView());
        $this->assertFalse(InboxStatsOverview::canView());
    }

    public function test_public_treatment_case_exposes_only_refer_id(): void
    {
        $patient = Patient::create(['full_name' => 'Private Patient']);
        $doctor = Doctor::create([
            'full_name' => 'Public Doctor',
            'public_profile_approved' => true,
        ]);
        $referName = ReferName::create([
            'first_name' => 'Private',
            'last_name' => 'Referrer',
            'full_name' => 'Private Referrer',
            'email' => 'private-referrer@example.test',
            'phone' => '+8801800000000',
            'account_status' => 'active',
        ]);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'refer_name_id' => $referName->id,
            'title' => 'Refer Name Privacy Case',
            'slug' => 'refer-name-privacy-case',
            'status' => 'published',
            'is_active' => true,
            'consent_status' => 'consented',
            'consent_at' => now(),
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'published_at' => now(),
        ]);
        $case->doctors()->attach($doctor->id);

        $response = $this->getJson('/api/v1/treatment-cases/refer-name-privacy-case')
            ->assertOk()
            ->assertJsonPath('data.refer_id', $referName->id);

        $this->assertStringNotContainsString('Private Referrer', $response->getContent());
        $this->assertStringNotContainsString('private-referrer@example.test', $response->getContent());
        $this->assertStringNotContainsString('+8801800000000', $response->getContent());
    }

    public function test_assignment_history_is_preserved_when_revoked(): void
    {
        $referName = ReferName::create([
            'first_name' => 'Assigned',
            'last_name' => 'Refer',
            'full_name' => 'Assigned Refer',
            'email' => 'assigned@example.test',
            'account_status' => 'active',
        ]);
        $patient = Patient::create(['full_name' => 'Assigned Patient']);

        $assignment = app(PatientReferNameAssignmentService::class)
            ->assign($patient, $referName, User::factory()->create());

        $this->assertDatabaseHas('patient_refer_name_assignments', [
            'patient_id' => $patient->id,
            'refer_name_id' => $referName->id,
            'revoked_at' => null,
        ]);

        app(PatientReferNameAssignmentService::class)
            ->revoke($assignment, User::factory()->create(), 'No longer needed');

        $this->assertNotNull($assignment->fresh()->revoked_at);
        $this->assertDatabaseHas('patient_refer_name_assignments', [
            'patient_id' => $patient->id,
            'refer_name_id' => $referName->id,
            'revocation_reason' => 'No longer needed',
        ]);
    }
}
