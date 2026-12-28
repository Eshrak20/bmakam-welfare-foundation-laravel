<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Pages\ResourceEditRecord;

class EditContactMessage extends ResourceEditRecord
{
    protected static string $resource = ContactMessageResource::class;
}
