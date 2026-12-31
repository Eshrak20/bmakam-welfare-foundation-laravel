<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Services\AuditLogService;
use Spatie\Permission\Models\Role;

class EditUser extends ResourceEditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $roles = is_array($data['roles'] ?? null) ? $data['roles'] : [];
        $superAdmin = Role::findByName(config('rbac.super_admin_role'), config('rbac.guard'));

        if ($roles !== []
            && in_array((string) $superAdmin->getKey(), array_map('strval', $roles), true)
            && ! auth()->user()?->hasRole(config('rbac.super_admin_role'))) {
            abort(403);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        app(AuditLogService::class)->record('user.authorization_updated', $this->record, [
            'is_active' => (bool) $this->record->is_active,
            'roles' => $this->record->roles()->pluck('name')->all(),
            'direct_permissions' => $this->record->permissions()->pluck('name')->all(),
        ]);
    }
}
