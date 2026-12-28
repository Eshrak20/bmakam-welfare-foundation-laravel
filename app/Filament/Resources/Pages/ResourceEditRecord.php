<?php

namespace App\Filament\Resources\Pages;

use Filament\Resources\Pages\EditRecord;

abstract class ResourceEditRecord extends EditRecord
{
    use RedirectsToResourceList;
}
