<?php

namespace App\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;

abstract class ResourceCreateRecord extends CreateRecord
{
    use RedirectsToResourceList;
}
