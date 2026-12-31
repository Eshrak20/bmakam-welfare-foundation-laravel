<?php

namespace App\Filament\Resources\ReferNameApplications\Tables;

use App\Enums\ReferNameApplicationStatus;
use App\Models\ReferNameApplication;
use App\Services\ReferNameApplicationService;
use App\Support\Rbac\AuthorizesPermissions;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReferNameApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('application_code')->label('Application')->searchable(),
                TextColumn::make('first_name')->searchable(),
                TextColumn::make('last_name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('submitted_at')->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'under_review' => 'Under Review',
                    'changes_requested' => 'Changes Requested',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (ReferNameApplication $record): bool => $record->status !== ReferNameApplicationStatus::Approved
                        && AuthorizesPermissions::check(auth()->user(), 'refer_name_applications.approve'))
                    ->action(function (ReferNameApplication $record): void {
                        app(ReferNameApplicationService::class)->approve($record, auth()->user());
                    }),
                Action::make('requestChanges')
                    ->label('Request changes')
                    ->form([Textarea::make('reason')->required()->maxLength(5000)])
                    ->visible(fn (ReferNameApplication $record): bool => $record->status !== ReferNameApplicationStatus::Approved
                        && AuthorizesPermissions::check(auth()->user(), 'refer_name_applications.request_changes'))
                    ->action(fn (ReferNameApplication $record, array $data) => app(ReferNameApplicationService::class)
                        ->requestChanges($record, $data['reason'], auth()->user())),
                Action::make('reject')
                    ->color('danger')
                    ->form([Textarea::make('reason')->required()->maxLength(5000)])
                    ->visible(fn (ReferNameApplication $record): bool => $record->status !== ReferNameApplicationStatus::Rejected
                        && AuthorizesPermissions::check(auth()->user(), 'refer_name_applications.reject'))
                    ->action(fn (ReferNameApplication $record, array $data) => app(ReferNameApplicationService::class)
                        ->reject($record, $data['reason'], auth()->user())),
            ]);
    }
}
