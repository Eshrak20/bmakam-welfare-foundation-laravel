<?php

namespace App\Filament\Resources\Doctors\Tables;

use App\Filament\Actions\CloneRecordAction;
use App\Models\Doctor;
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

class DoctorsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('doctor_code')->label('Doctor ID')->searchable()->copyable(),
                TextColumn::make('full_name')->searchable()->sortable(),
                TextColumn::make('specialty')->html()->searchable(),
                TextColumn::make('qualifications')->searchable()->limit(50),
                TextColumn::make('treatment_cases_count')->counts('treatmentCases')->label('Cases')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('public_profile_approved')->label('Public profile')->boolean(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('specialty')
                    ->options(fn () => Doctor::query()
                        ->whereNotNull('specialty')
                        ->pluck('specialty')
                        ->map(fn (string $specialty): string => trim(strip_tags($specialty)))
                        ->filter()
                        ->unique()
                        ->mapWithKeys(fn (string $specialty): array => [$specialty => $specialty])
                        ->all())
                    ->query(fn ($query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn ($query, string $specialty) => $query->where('specialty', 'like', "%{$specialty}%"),
                    )),
                TernaryFilter::make('is_active')->label('Status'),
                TernaryFilter::make('public_profile_approved')->label('Public profile approved'),
            ])
            ->recordActions([CloneRecordAction::make(), EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([
                DeleteBulkAction::make(),
                ForceDeleteBulkAction::make(),
                RestoreBulkAction::make(),
            ])])
            ->emptyStateHeading('No doctors');
    }
}
