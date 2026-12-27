<?php

namespace App\Services;

use App\Models\Address;
use Illuminate\Database\Eloquent\Collection;

class AddressService
{
    public function getActiveAddresses(): Collection
    {
        return Address::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id',
                'label',
                'street',
                'address_en',
                'address_bn',
                'address_ar',
                'phone',
                'email',
            ]);
    }
}