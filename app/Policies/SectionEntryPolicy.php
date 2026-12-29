<?php

namespace App\Policies;

use App\Models\SectionEntry;
use App\Models\User;

class SectionEntryPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, SectionEntry $entry): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, SectionEntry $entry): bool { return true; }
    public function delete(User $user, SectionEntry $entry): bool { return true; }
    public function deleteAny(User $user): bool { return true; }
    public function restore(User $user, SectionEntry $entry): bool { return true; }
    public function forceDelete(User $user, SectionEntry $entry): bool { return true; }
}
