<?php

namespace App\Filament\Resources\Donations\Pages;

use App\Filament\Resources\Donations\DonationResource;
use App\Filament\Resources\Pages\RedirectsToResourceList;
use Filament\Resources\Pages\EditRecord;

class EditDonation extends EditRecord
{
    use RedirectsToResourceList;

    protected static string $resource = DonationResource::class;
}
