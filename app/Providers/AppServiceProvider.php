<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\Donation;
use App\Policies\ContactMessagePolicy;
use App\Policies\DonationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Donation::class, DonationPolicy::class);
        Gate::policy(ContactMessage::class, ContactMessagePolicy::class);
    }
}
