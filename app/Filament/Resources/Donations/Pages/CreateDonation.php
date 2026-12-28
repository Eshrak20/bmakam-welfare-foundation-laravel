<?php

namespace App\Filament\Resources\Donations\Pages;

use App\Filament\Resources\Donations\DonationResource;
use App\Filament\Resources\Pages\ResourceCreateRecord;

class CreateDonation extends ResourceCreateRecord
{
    protected static string $resource = DonationResource::class;
}
