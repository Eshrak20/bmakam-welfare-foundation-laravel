<?php

namespace App\Policies;

use App\Models\Speech;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class SpeechPolicy
{
    public function viewAny(User $user): bool
    {
        return AuthorizesPermissions::check($user, 'sections.view');
    }

    public function view(User $user, Speech $speech): bool
    {
        return AuthorizesPermissions::check($user, 'sections.view');
    }

    public function create(User $user): bool
    {
        return AuthorizesPermissions::check($user, 'sections.create');
    }

    public function update(User $user, Speech $speech): bool
    {
        return AuthorizesPermissions::check($user, 'sections.update');
    }

    public function delete(User $user, Speech $speech): bool
    {
        return AuthorizesPermissions::check($user, 'sections.delete');
    }

    public function deleteAny(User $user): bool
    {
        return AuthorizesPermissions::check($user, 'sections.delete');
    }

    public function publish(User $user, Speech $speech): bool
    {
        return AuthorizesPermissions::check($user, 'website_content.publish');
    }
}
