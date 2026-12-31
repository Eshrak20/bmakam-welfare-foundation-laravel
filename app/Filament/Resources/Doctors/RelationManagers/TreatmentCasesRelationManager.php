<?php

namespace App\Filament\Resources\Doctors\RelationManagers;

use App\Filament\Resources\TreatmentCases\TreatmentCaseResource;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TreatmentCasesRelationManager extends RelationManager
{
    protected static string $relationship = 'treatmentCases';

    protected static ?string $title = 'Patients and treatment history';

    public function table(Table $table): Table
    {
        return $table->defaultSort('treatment_cases.created_at', 'desc')
            ->columns([
                TextColumn::make('case_code')->label('Case ID')->searchable(),
                TextColumn::make('title')->searchable()->url(fn ($record) => TreatmentCaseResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('patient.full_name')->label('Patient (private)')->searchable(),
                TextColumn::make('pivot.role')->label('Role'),
                TextColumn::make('treatment_start_date')->date()->sortable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('publication_approved')->label('Approved')->badge(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
