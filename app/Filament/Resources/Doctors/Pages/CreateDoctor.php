<?php

namespace App\Filament\Resources\Doctors\Pages;

use App\Filament\Resources\Doctors\DoctorResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;

class CreateDoctor extends ResourceCreateRecord
{
    protected static string $resource = DoctorResource::class;
}
