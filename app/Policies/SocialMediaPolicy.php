<?php

namespace App\Policies;

use App\Models\SocialMedia;
use App\Models\User;

class SocialMediaPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, SocialMedia $socialMedia): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, SocialMedia $socialMedia): bool { return true; }
    public function delete(User $user, SocialMedia $socialMedia): bool { return true; }
    public function deleteAny(User $user): bool { return true; }
}
