<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Pages\RedirectsToResourceList;
use Filament\Resources\Pages\EditRecord;

class EditContactMessage extends EditRecord
{
    use RedirectsToResourceList;

    protected static string $resource = ContactMessageResource::class;
}
