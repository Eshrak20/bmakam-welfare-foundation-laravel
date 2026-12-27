<?php

namespace App\Services;

use App\Models\SocialMedia;
use Illuminate\Database\Eloquent\Collection;

class SocialMediaService
{
    public function getActiveSocialMedia(): Collection
    {
        return SocialMedia::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id',
                'platform',
                'icon',
                'url',
            ]);
    }
}