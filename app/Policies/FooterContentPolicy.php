<?php

namespace App\Policies;

use App\Models\FooterContent;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class FooterContentPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function view(User $user, FooterContent $footerContent): bool { return AuthorizesPermissions::check($user, 'sections.view'); }
    public function create(User $user): bool { return ! FooterContent::query()->exists() && AuthorizesPermissions::check($user, 'sections.create'); }
    public function update(User $user, FooterContent $footerContent): bool { return AuthorizesPermissions::check($user, 'sections.update'); }
    public function delete(User $user, FooterContent $footerContent): bool { return false; }
    public function deleteAny(User $user): bool { return false; }
}
