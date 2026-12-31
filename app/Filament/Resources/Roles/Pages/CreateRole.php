<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Services\AuditLogService;

class CreateRole extends ResourceCreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['guard_name'] = config('rbac.guard');

        if (($data['name'] ?? null) === config('rbac.super_admin_role')
            && ! auth()->user()?->hasRole(config('rbac.super_admin_role'))) {
            abort(403);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AuditLogService::class)->record('role.created', $this->record);
    }
}
