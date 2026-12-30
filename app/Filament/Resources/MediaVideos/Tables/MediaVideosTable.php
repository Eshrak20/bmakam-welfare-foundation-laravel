<?php

namespace App\Filament\Resources\MediaVideos\Tables;

use App\Filament\Actions\CloneRecordAction;
use App\Models\MediaVideo;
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

class MediaVideosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('category'))
            ->defaultSort('event_date', 'desc')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('No media videos yet')
            ->emptyStateDescription('Add a YouTube or uploaded video for public viewing.')
            ->emptyStateIcon('heroicon-o-video-camera')
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('Thumbnail')
                    ->disk('public')
                    ->getStateUsing(fn (MediaVideo $record) => $record->thumbnail ?: ($record->video_id ? 'https://img.youtube.com/vi/'.$record->video_id.'/hqdefault.jpg' : null))
                    ->square(),
                TextColumn::make('title_en')
                    ->label('Title')
                    ->placeholder('Untitled video')
                    ->searchable(),
                TextColumn::make('title_bn')
                    ->label('Title (BN)')
                    ->searchable(),
                TextColumn::make('title_ar')
                    ->label('Title (AR)')
                    ->searchable(),
                TextColumn::make('category.name_en')
                    ->label('Category')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('event_name_en')
                    ->label('Event')
                    ->placeholder('Not specified')
                    ->searchable(),
                TextColumn::make('event_name_bn')
                    ->label('Event (BN)')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('event_name_ar')
                    ->label('Event (AR)')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('video_type')
                    ->label('Source')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'youtube' ? 'YouTube' : 'Uploaded'),
                TextColumn::make('event_date')
                    ->label('Event date')
                    ->date()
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
                SelectFilter::make('video_type')
                    ->label('Source')
                    ->options([
                        'youtube' => 'YouTube',
                        'uploaded' => 'Uploaded Video',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),
                SelectFilter::make('event_year')
                    ->label('Event year')
                    ->options(fn (): array => MediaVideo::query()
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
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'published']))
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
