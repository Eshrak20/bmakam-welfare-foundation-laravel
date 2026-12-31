<?php

namespace App\Filament\Resources\TreatmentCases\Tables;

use App\Filament\Actions\CloneRecordAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TreatmentCasesTable
{
    public static function configure(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with(['patient:id,patient_code,full_name', 'doctors:id,doctor_code,full_name']))
            ->defaultSort('created_at', 'desc')->reorderable('sort_order')->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('case_code')->label('Case ID')->searchable()->copyable(),
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('patient.full_name')->label('Patient (private)')->searchable(),
                TextColumn::make('doctors.full_name')->label('Doctors')->listWithLineBreaks(),
                TextColumn::make('treatment_start_date')->date()->sortable(),
                TextColumn::make('status')->badge(),
                IconColumn::make('is_active')->boolean(),
                IconColumn::make('publication_approved')->label('Approved')->boolean(),
                IconColumn::make('public_disease_types_approved')->label('Diseases public')->boolean(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
                TextColumn::make('sort_order')->numeric()->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']),
                SelectFilter::make('patient_id')->relationship('patient', 'full_name')->searchable(),
                SelectFilter::make('doctors')->relationship('doctors', 'full_name')->searchable(),
                TernaryFilter::make('is_active')->label('Active'),
                TernaryFilter::make('publication_approved')->label('Publication approved'),
                TernaryFilter::make('public_disease_types_approved')->label('Disease disclosure approved'),
                TernaryFilter::make('is_featured')->label('Featured'),
            ])
            ->recordActions([CloneRecordAction::make(), EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([
                DeleteBulkAction::make(),
                ForceDeleteBulkAction::make(),
                RestoreBulkAction::make(),
            ])])
            ->emptyStateHeading('No treatment cases');
    }
}
