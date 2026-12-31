<?php

namespace App\Filament\Resources\MediaCategories;

use App\Filament\Resources\MediaCategories\Pages\CreateMediaCategory;
use App\Filament\Resources\MediaCategories\Pages\EditMediaCategory;
use App\Filament\Resources\MediaCategories\Pages\ListMediaCategories;
use App\Filament\Resources\MediaCategories\Schemas\MediaCategoryForm;
use App\Filament\Resources\MediaCategories\Tables\MediaCategoriesTable;
use App\Models\MediaCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class MediaCategoryResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'media';
    protected static ?string $model = MediaCategory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Categories';

    protected static string|UnitEnum|null $navigationGroup = 'Media Management';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return MediaCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MediaCategoriesTable::configure($table);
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
            'index' => ListMediaCategories::route('/'),
            'create' => CreateMediaCategory::route('/create'),
            'edit' => EditMediaCategory::route('/{record}/edit'),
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
