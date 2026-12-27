<?php

namespace App\Filament\Resources\Addresses\Pages;

use App\Filament\Resources\Addresses\AddressResource;
use App\Filament\Resources\Pages\RedirectsToResourceList;
use Filament\Resources\Pages\CreateRecord;

class CreateAddress extends CreateRecord
{
    use RedirectsToResourceList;

    protected static string $resource = AddressResource::class;

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Address created successfully.';
    }
}
