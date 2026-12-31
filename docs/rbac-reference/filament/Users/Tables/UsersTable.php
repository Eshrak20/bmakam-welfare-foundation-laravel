<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Filters\DateRangeFilter;
use App\Models\User;
use App\Services\AdminLoginHistoryService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->separator(','),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('email_verified_at')
                    ->label('Verified')
                    ->dateTime('d M Y')
                    ->placeholder('Pending')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                DateRangeFilter::make(),
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('All users')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('deactivate')
                    ->label('Deactivate')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Deactivate this user?')
                    ->modalDescription('This will immediately log the user out of every browser and revoke access to the admin panel.')
                    ->visible(fn (User $record): bool => auth()->user()?->hasRole(config('rbac.super_admin_role')) === true
                        && ! $record->is(auth()->user())
                        && (bool) $record->is_active)
                    ->action(function (User $record): void {
                        app(AdminLoginHistoryService::class)->deactivateUser($record);

                        Notification::make()
                            ->title('User deactivated')
                            ->success()
                            ->send();
                    }),
                Action::make('activate')
                    ->label('Activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => auth()->user()?->hasRole(config('rbac.super_admin_role')) === true
                        && (bool) ! $record->is_active)
                    ->action(function (User $record): void {
                        app(AdminLoginHistoryService::class)->activateUser($record);

                        Notification::make()
                            ->title('User activated')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
