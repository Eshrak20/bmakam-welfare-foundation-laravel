<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Filament\Resources\Patients\PatientResource;

class CreatePatient extends ResourceCreateRecord
{
    protected static string $resource = PatientResource::class;
}
