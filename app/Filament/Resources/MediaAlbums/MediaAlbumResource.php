<?php

namespace App\Filament\Resources\MediaAlbums;

use App\Filament\Resources\MediaAlbums\Pages\CreateMediaAlbum;
use App\Filament\Resources\MediaAlbums\Pages\EditMediaAlbum;
use App\Filament\Resources\MediaAlbums\Pages\ListMediaAlbums;
use App\Filament\Resources\MediaAlbums\Schemas\MediaAlbumForm;
use App\Filament\Resources\MediaAlbums\Tables\MediaAlbumsTable;
use App\Models\MediaAlbum;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class MediaAlbumResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'media';
    protected static ?string $model = MediaAlbum::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationLabel = 'Photo Albums';

    protected static string|UnitEnum|null $navigationGroup = 'Media Management';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return MediaAlbumForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MediaAlbumsTable::configure($table);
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
            'index' => ListMediaAlbums::route('/'),
            'create' => CreateMediaAlbum::route('/create'),
            'edit' => EditMediaAlbum::route('/{record}/edit'),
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
