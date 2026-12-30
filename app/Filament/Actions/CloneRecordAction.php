<?php

namespace App\Filament\Actions;

use App\Services\RecordCloneService;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

class CloneRecordAction
{
    public static function make(): Action
    {
        return Action::make('clone')
            ->label('Clone')
            ->icon('heroicon-o-square-2-stack')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Clone this record?')
            ->modalDescription('A separate copy will be created with a new ID and a unique slug where applicable. Uploaded files and gallery items will be copied.')
            ->successNotificationTitle('Record cloned')
            ->action(fn (Model $record): Model => app(RecordCloneService::class)->duplicate($record));
    }
}
