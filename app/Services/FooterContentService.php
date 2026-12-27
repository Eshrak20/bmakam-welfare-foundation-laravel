<?php

namespace App\Services;

use App\Models\FooterContent;

class FooterContentService
{
    /**
     * Create a new class instance.
     */
    public function getFooterContent(): ?FooterContent
    {
        return FooterContent::query()->first();
    }
}
