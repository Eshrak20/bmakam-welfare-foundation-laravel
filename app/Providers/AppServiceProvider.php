<?php

namespace App\Providers;

use App\Models\Address;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\FooterContent;
use App\Models\SocialMedia;
use App\Models\AboutUs;
use App\Models\Speech;
use App\Policies\AddressPolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\DonationPolicy;
use App\Policies\FooterContentPolicy;
use App\Policies\SocialMediaPolicy;
use App\Policies\AboutUsPolicy;
use App\Policies\SpeechPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
    }
}
