<?php

namespace App\Policies;

use App\Models\Address;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class AddressPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function view(User $user, Address $address): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'sections.create'); }
    public function update(User $user, Address $address): bool { return AuthorizesPermissions::check($user, 'sections.update'); }
    public function delete(User $user, Address $address): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
}
