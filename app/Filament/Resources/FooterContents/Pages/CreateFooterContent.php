<?php

namespace App\Filament\Resources\FooterContents\Pages;

use App\Filament\Resources\FooterContents\FooterContentResource;
use App\Filament\Resources\Pages\RedirectsToResourceList;
use App\Models\FooterContent;
use Filament\Resources\Pages\CreateRecord;

class CreateFooterContent extends CreateRecord
{
    use RedirectsToResourceList;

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

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Footer content created successfully.';
    }
}
