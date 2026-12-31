<?php

namespace App\Providers;

use App\Models\AboutUs;
use App\Models\Address;
use App\Models\ContactMessage;
use App\Models\DiseaseType;
use App\Models\Doctor;
use App\Models\Donation;
use App\Models\FooterContent;
use App\Models\Patient;
use App\Models\PatientReferral;
use App\Models\ReferName;
use App\Models\Section;
use App\Models\SectionEntry;
use App\Models\SocialMedia;
use App\Models\Speech;
use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Models\User;
use App\Policies\AboutUsPolicy;
use App\Policies\AddressPolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\DiseaseTypePolicy;
use App\Policies\DoctorPolicy;
use App\Policies\DonationPolicy;
use App\Policies\FooterContentPolicy;
use App\Policies\PatientPolicy;
use App\Policies\PatientReferralPolicy;
use App\Policies\ReferNamePolicy;
use App\Policies\RolePolicy;
use App\Policies\SectionEntryPolicy;
use App\Policies\SectionPolicy;
use App\Policies\SocialMediaPolicy;
use App\Policies\SpeechPolicy;
use App\Policies\TreatmentCasePolicy;
use App\Policies\TreatmentDocumentPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Donation::class, DonationPolicy::class);
        Gate::policy(ContactMessage::class, ContactMessagePolicy::class);
        Gate::policy(Address::class, AddressPolicy::class);
        Gate::policy(SocialMedia::class, SocialMediaPolicy::class);
        Gate::policy(FooterContent::class, FooterContentPolicy::class);
        Gate::policy(AboutUs::class, AboutUsPolicy::class);
        Gate::policy(Speech::class, SpeechPolicy::class);
        Gate::policy(Section::class, SectionPolicy::class);
        Gate::policy(SectionEntry::class, SectionEntryPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Doctor::class, DoctorPolicy::class);
        Gate::policy(TreatmentCase::class, TreatmentCasePolicy::class);
        Gate::policy(TreatmentDocument::class, TreatmentDocumentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(ReferName::class, ReferNamePolicy::class);
        Gate::policy(PatientReferral::class, PatientReferralPolicy::class);
        Gate::policy(DiseaseType::class, DiseaseTypePolicy::class);
    }
}
