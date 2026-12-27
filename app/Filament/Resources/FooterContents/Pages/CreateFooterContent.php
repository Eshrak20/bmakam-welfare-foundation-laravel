<?php

namespace App\Filament\Resources\FooterContents\Pages;

use App\Filament\Resources\FooterContents\FooterContentResource;
use App\Models\FooterContent;
use Filament\Resources\Pages\CreateRecord;

class CreateFooterContent extends CreateRecord
{
    protected static string $resource = FooterContentResource::class;

    public function mount(): void
    {
        if (FooterContent::query()->exists()) {
            $record = FooterContent::query()->firstOrFail();
            $this->redirect(FooterContentResource::getUrl('edit', ['record' => $record]));

            return;
        }

        parent::mount();
    }

    protected function getRedirectUrl(): string
    {
        return FooterContentResource::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Footer content created successfully.';
    }
}
