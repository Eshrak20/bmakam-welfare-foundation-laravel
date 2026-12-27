<?php

namespace App\Filament\Resources\Pages;

trait RedirectsToResourceList
{
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
