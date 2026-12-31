<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Services\AuditLogService;

class EditRole extends ResourceEditRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['guard_name'] = config('rbac.guard');

        if ($this->record->name === config('rbac.super_admin_role')
            && ! auth()->user()?->hasRole(config('rbac.super_admin_role'))) {
            abort(403);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        app(AuditLogService::class)->record('role.permissions_updated', $this->record, [
            'permissions' => $this->record->permissions()->pluck('name')->all(),
        ]);
    }
}
