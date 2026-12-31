<?php

namespace App\Policies;

use App\Models\SectionEntry;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class SectionEntryPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function view(User $user, SectionEntry $entry): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'sections.create'); }
    public function update(User $user, SectionEntry $entry): bool { return AuthorizesPermissions::check($user, 'sections.update'); }
    public function delete(User $user, SectionEntry $entry): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
    public function restore(User $user, SectionEntry $entry): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
    public function forceDelete(User $user, SectionEntry $entry): bool { return AuthorizesPermissions::check($user, 'sections.delete'); }
}
