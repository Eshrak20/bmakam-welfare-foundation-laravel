<?php

namespace App\Filament\Resources\ReferNameApplications\Pages;

use App\Filament\Resources\ReferNameApplications\ReferNameApplicationResource;
use App\Models\User;
use App\Services\ReferNameInvitationService;
use App\Support\Rbac\AuthorizesPermissions;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListReferNameApplications extends ListRecords
{
    protected static string $resource = ReferNameApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite')
                ->label('Invite Refer Name')
                ->icon('heroicon-o-envelope')
                ->form([
                    TextInput::make('email')->email()->required()->maxLength(255),
                    TextInput::make('expiry_days')->label('Invitation validity (days)')
                        ->numeric()->integer()->minValue(1)->maxValue(30)->default(7)->required(),
                ])
                ->visible(fn (): bool => AuthorizesPermissions::check(auth()->user(), 'refer_name_invitations.manage'))
                ->action(function (array $data): void {
                    $actor = auth()->user();
                    abort_unless($actor instanceof User, 403);
                    app(ReferNameInvitationService::class)->create(
                        $data['email'],
                        $actor,
                        (int) $data['expiry_days'],
                    );
                    Notification::make()
                        ->title('Invitation sent')
                        ->success()
                        ->send();
                }),
        ];
    }
}
