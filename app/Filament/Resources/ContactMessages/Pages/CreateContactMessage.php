<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;

class CreateContactMessage extends ResourceCreateRecord
{
    protected static string $resource = ContactMessageResource::class;
}
