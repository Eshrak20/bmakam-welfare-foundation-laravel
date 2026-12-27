<?php

namespace App\Filament\Resources\FooterContents\Pages;

use App\Filament\Resources\FooterContents\FooterContentResource;
use App\Models\FooterContent;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFooterContents extends ListRecords
{
    protected static string $resource = FooterContentResource::class;

    public function mount(): void
    {
        $record = FooterContent::query()->first();

        if ($record) {
            $this->redirect(FooterContentResource::getUrl('edit', ['record' => $record]));

            return;
        }

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Create footer content')
                ->icon('heroicon-o-plus')
                ->visible(fn (): bool => ! FooterContent::query()->exists()),
        ];
    }
}
