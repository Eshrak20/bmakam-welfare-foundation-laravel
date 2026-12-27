<?php

namespace App\Policies;

use App\Models\FooterContent;
use App\Models\User;

class FooterContentPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, FooterContent $footerContent): bool { return true; }
    public function create(User $user): bool { return ! FooterContent::query()->exists(); }
    public function update(User $user, FooterContent $footerContent): bool { return true; }
    public function delete(User $user, FooterContent $footerContent): bool { return false; }
    public function deleteAny(User $user): bool { return false; }
}
