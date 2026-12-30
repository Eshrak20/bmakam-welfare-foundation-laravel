<?php

namespace App\Filament\Resources\MediaAlbums\Tables;

use App\Filament\Actions\CloneRecordAction;
use App\Models\MediaAlbum;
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

class MediaAlbumsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'images:id,album_id,image,sort_order'])->withCount('images'))
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('No photo albums yet')
            ->emptyStateDescription('Create an album and upload its photographs.')
            ->emptyStateIcon('heroicon-o-photo')
            ->columns([
                ImageColumn::make('cover_image')
                    ->label('Cover')
                    ->disk('public')
                    ->getStateUsing(fn (MediaAlbum $record) => $record->cover_image ?: $record->images->sortBy('sort_order')->first()?->image)
                    ->square(),
                TextColumn::make('title_en')
                    ->label('Album title (EN)')
                    ->placeholder('Untitled album')
                    ->searchable(),
                TextColumn::make('title_bn')
                    ->label('Album title (BN)')
                    ->placeholder('শিরোনাম নেই')
                    ->searchable(),
                TextColumn::make('title_ar')
                    ->label('Album title (AR)')
                    ->placeholder('بدون عنوان')
                    ->searchable(),
                TextColumn::make('event_name_en')
                    ->label('Event name')
                    ->placeholder('Not specified')
                    ->searchable(),
                TextColumn::make('event_name_bn')
                    ->label('Event name (BN)')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('event_name_ar')
                    ->label('Event name (AR)')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('category.name_en')
                    ->label('Category')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('event_date')
                    ->label('Event date')
                    ->date()
                    ->sortable(),
                TextColumn::make('images_count')
                    ->label('Photographs')
                    ->sortable(),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'archived' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('category')
                    ->relationship('category', 'name_en')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),
                SelectFilter::make('event_year')
                    ->label('Event year')
                    ->options(fn (): array => MediaAlbum::query()
                        ->whereNotNull('event_date')
                        ->pluck('event_date')
                        ->map(fn ($date) => $date->format('Y'))
                        ->unique()
                        ->sortDesc()
                        ->mapWithKeys(fn (string $year): array => [$year => $year])
                        ->all())
                    ->query(fn ($query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn ($query, $year) => $query->whereYear('event_date', $year),
                    )),
                TernaryFilter::make('is_featured')
                    ->label('Featured')
                    ->trueLabel('Featured')
                    ->falseLabel('Not featured'),
            ])
            ->recordActions([
                CloneRecordAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->label('Publish')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(function (MediaAlbum $album): void {
                                if ($album->images()->exists()) {
                                    $album->update(['status' => 'published']);
                                }
                            });
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unpublish')
                        ->label('Move to draft')
                        ->icon('heroicon-o-pencil')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'draft']))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
