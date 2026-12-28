<?php

namespace App\Policies;

use App\Models\AboutUs;
use App\Models\User;

class AboutUsPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AboutUs $aboutUs): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, AboutUs $aboutUs): bool
    {
        return true;
    }

    public function delete(User $user, AboutUs $aboutUs): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function publish(User $user, AboutUs $aboutUs): bool
    {
        return true;
    }
}
