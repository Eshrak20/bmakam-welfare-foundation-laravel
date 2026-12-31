<?php

namespace App\Filament\Resources\PatientReferrals\Pages;

use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Filament\Resources\PatientReferrals\PatientReferralResource;
use Filament\Resources\Pages\ListRecords;

class ListPatientReferrals extends ListRecords
{
    protected static string $resource = PatientReferralResource::class;
}
