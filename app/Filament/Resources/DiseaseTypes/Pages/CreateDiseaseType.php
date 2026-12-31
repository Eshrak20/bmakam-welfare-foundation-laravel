<?php

namespace App\Filament\Resources\DiseaseTypes\Pages;

use App\Filament\Resources\DiseaseTypes\DiseaseTypeResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;

class CreateDiseaseType extends ResourceCreateRecord
{
    protected static string $resource = DiseaseTypeResource::class;
}
