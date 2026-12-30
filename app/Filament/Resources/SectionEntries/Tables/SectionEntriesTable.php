<?php

namespace App\Filament\Resources\SectionEntries\Tables;

use App\Enums\Sections\SectionEntryStatus;
use App\Filament\Actions\CloneRecordAction;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class SectionEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['section:id,title_en,slug', 'mediaCategory:id,name_en,name_bn,name_ar,slug']))
            ->defaultSort('created_at', 'desc')
            ->reorderable('sort_order')
            ->paginated([10, 25, 50])
            ->columns([
                ImageColumn::make('cover_image')->label('Cover')->disk('public')->square(),
                TextColumn::make('title_en')->label('English title')->searchable()->sortable(),
                TextColumn::make('section.title_en')->label('Section')->searchable()->sortable(),
                TextColumn::make('mediaCategory.name_en')->label('Media category')->searchable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (SectionEntryStatus|string $state): string => ucfirst(is_object($state) ? $state->value : $state))
                    ->color(fn (SectionEntryStatus|string $state): string => match (is_object($state) ? $state->value : $state) {
                        'published' => 'success',
                        'archived' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('show_on_home')->label('Homepage')->boolean(),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
                TextColumn::make('sort_order')->label('Order')->numeric()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('section_id')->relationship('section', 'title_en')->searchable()->preload(),
                SelectFilter::make('media_category_id')->relationship('mediaCategory', 'name_en')->searchable()->preload(),
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'published' => 'Published',
                    'archived' => 'Archived',
                ]),
                TernaryFilter::make('is_active')->label('Active'),
                TernaryFilter::make('show_on_home')->label('Homepage'),
                TernaryFilter::make('is_featured')->label('Featured'),
            ])
            ->recordActions([CloneRecordAction::make(), EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->label('Publish')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'published']))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('draft')
                        ->label('Move to draft')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'draft']))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No section entries yet')
            ->emptyStateDescription('Create content and assign it to a section and media category.');
    }
}
