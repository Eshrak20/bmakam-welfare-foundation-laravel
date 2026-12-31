<?php

namespace App\Filament\Resources\Patients\Tables;

use App\Filament\Actions\CloneRecordAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class PatientsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('patient_code')->label('Patient ID')->searchable()->copyable(),
                TextColumn::make('full_name')->label('Name (private)')->searchable()->sortable(),
                TextColumn::make('phone')->label('Phone (private)')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('diseaseTypes.name_en')
                    ->label('Disease types (private)')
                    ->badge()
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('treatment_cases_count')->counts('treatmentCases')->label('Cases')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                TernaryFilter::make('is_active')->label('Status'),
            ])
            ->recordActions([ViewAction::make(), CloneRecordAction::make(), EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([
                DeleteBulkAction::make(),
                ForceDeleteBulkAction::make(),
                RestoreBulkAction::make(),
            ])])
            ->emptyStateHeading('No patients')
            ->emptyStateDescription('Patient information is confidential and available only to authorized staff.');
    }
}
