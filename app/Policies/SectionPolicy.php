<?php

namespace App\Policies;

use App\Models\Section;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class SectionPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function view(User $user, Section $section): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'sections.create'); }
    public function update(User $user, Section $section): bool { return AuthorizesPermissions::check($user, 'sections.update'); }
    public function delete(User $user, Section $section): bool { return ! $section->entries()->exists() && AuthorizesPermissions::check($user, 'sections.delete'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
    public function restore(User $user, Section $section): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
    public function forceDelete(User $user, Section $section): bool { return ! $section->entries()->exists() && AuthorizesPermissions::check($user, 'sections.delete'); }
}
