<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Services\AuditLogService;

class CreateUser extends ResourceCreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        app(AuditLogService::class)->record('user.created', $this->record);
    }
}
