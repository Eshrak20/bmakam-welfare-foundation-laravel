<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class ContactMessagePolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'admin.access'); }
    public function view(User $user, ContactMessage $message): bool { return AuthorizesPermissions::check($user, 'admin.access'); }
    public function create(User $user): bool { return false; }
    public function update(User $user, ContactMessage $message): bool { return AuthorizesPermissions::check($user, 'admin.access'); }
    public function delete(User $user, ContactMessage $message): bool { return AuthorizesPermissions::check($user, 'admin.access'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'admin.access'); }
}
