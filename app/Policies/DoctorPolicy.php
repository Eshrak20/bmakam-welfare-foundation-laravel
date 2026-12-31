<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;

class DoctorPolicy
{
    public function viewAny(User $user): bool { return AuthorizesPermissions::check($user, 'doctors.view'); }
    public function view(User $user, Doctor $doctor): bool { return AuthorizesPermissions::check($user, 'doctors.view'); }
    public function create(User $user): bool { return AuthorizesPermissions::check($user, 'doctors.create'); }
    public function update(User $user, Doctor $doctor): bool { return AuthorizesPermissions::check($user, 'doctors.update'); }
    public function delete(User $user, Doctor $doctor): bool { return AuthorizesPermissions::check($user, 'doctors.delete'); }
    public function deleteAny(User $user): bool { return AuthorizesPermissions::check($user, 'doctors.delete'); }
    public function restore(User $user, Doctor $doctor): bool { return AuthorizesPermissions::check($user, 'doctors.delete'); }
    public function forceDelete(User $user, Doctor $doctor): bool { return AuthorizesPermissions::check($user, 'doctors.delete'); }
}
