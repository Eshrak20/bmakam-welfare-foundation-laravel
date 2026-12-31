<?php

namespace App\Filament\Resources\Permissions\Pages;

use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;

class CreatePermission extends ResourceCreateRecord
{
    protected static string $resource = PermissionResource::class;
}
