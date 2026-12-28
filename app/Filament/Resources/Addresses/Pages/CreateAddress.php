<?php

namespace App\Filament\Resources\Addresses\Pages;

use App\Filament\Resources\Addresses\AddressResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;

class CreateAddress extends ResourceCreateRecord
{
    protected static string $resource = AddressResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Address created successfully.';
    }
}
