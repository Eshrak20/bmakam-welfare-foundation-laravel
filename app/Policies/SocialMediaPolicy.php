<?php

namespace App\Policies;

use App\Models\SocialMedia;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class SocialMediaPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function view(User $user, SocialMedia $socialMedia): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'sections.create'); }
    public function update(User $user, SocialMedia $socialMedia): bool { return AuthorizesPermissions::check($user, 'sections.update'); }
    public function delete(User $user, SocialMedia $socialMedia): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
}
