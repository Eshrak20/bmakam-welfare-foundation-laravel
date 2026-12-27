<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'label',
        'street',
        'address_en',
        'address_bn',
        'address_ar',
        'phone',
        'email',
        'sort_order',
        'is_active',
    ];
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}