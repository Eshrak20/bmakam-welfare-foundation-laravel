<?php

namespace App\Policies;

use App\Models\Donation;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class DonationPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'donations.view'); }
    public function view(User $user, Donation $donation): bool { return AuthorizesPermissions::check($user, 'donations.view'); }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'donations.create'); }
    public function update(User $user, Donation $donation): bool { return AuthorizesPermissions::check($user, 'donations.update'); }
    public function delete(User $user, Donation $donation): bool { return AuthorizesPermissions::check($user, 'donations.delete'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'donations.delete'); }
}
