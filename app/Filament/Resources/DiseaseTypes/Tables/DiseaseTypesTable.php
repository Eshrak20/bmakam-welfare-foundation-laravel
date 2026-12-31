<?php

namespace App\Filament\Resources\DiseaseTypes\Tables;

use App\Models\DiseaseType;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DiseaseTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort_order')
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('name_en')->label('English name')->searchable()->sortable(),
                TextColumn::make('name_bn')->label('Bangla name')->searchable(),
                TextColumn::make('name_ar')->label('Arabic name')->searchable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('patients_count')->counts('patients')->label('Patients')->sortable(),
                TextColumn::make('sort_order')->numeric()->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->hidden(fn (DiseaseType $record): bool => $record->patients()->exists())
                    ->tooltip('Assigned disease types cannot be deleted; deactivate them instead.'),
            ])
            ->emptyStateHeading('No disease types')
            ->emptyStateDescription('Create reusable disease types for patient records.');
    }
}
