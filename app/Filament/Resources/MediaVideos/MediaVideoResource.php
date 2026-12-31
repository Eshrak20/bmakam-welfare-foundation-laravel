<?php

namespace App\Filament\Resources\MediaVideos;

use App\Filament\Resources\MediaVideos\Pages\CreateMediaVideo;
use App\Filament\Resources\MediaVideos\Pages\EditMediaVideo;
use App\Filament\Resources\MediaVideos\Pages\ListMediaVideos;
use App\Filament\Resources\MediaVideos\Schemas\MediaVideoForm;
use App\Filament\Resources\MediaVideos\Tables\MediaVideosTable;
use App\Models\MediaVideo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class MediaVideoResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'media';
    protected static ?string $model = MediaVideo::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-video-camera';

    protected static ?string $navigationLabel = 'Videos';

    protected static string|UnitEnum|null $navigationGroup = 'Media Management';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return MediaVideoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MediaVideosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaVideos::route('/'),
            'create' => CreateMediaVideo::route('/create'),
            'edit' => EditMediaVideo::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
