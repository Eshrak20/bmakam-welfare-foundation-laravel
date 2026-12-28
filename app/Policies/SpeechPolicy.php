<?php

namespace App\Policies;

use App\Models\Speech;
use App\Models\User;

class SpeechPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Speech $speech): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Speech $speech): bool
    {
        return true;
    }

    public function delete(User $user, Speech $speech): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function publish(User $user, Speech $speech): bool
    {
        return true;
    }
}
