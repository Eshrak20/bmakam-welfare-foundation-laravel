<?php

namespace App\Filament\Resources\DynamicFieldCategories;

use App\Filament\Resources\Concerns\RequiresDynamicFieldManagement;
use App\Filament\Resources\DynamicFieldCategories\Schemas\DynamicFieldCategoryForm;
use App\Models\DynamicFieldCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DynamicFieldCategoryResource extends Resource
{
    use RequiresDynamicFieldManagement;

    protected static ?string $model = DynamicFieldCategory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Field Categories';

    protected static string|UnitEnum|null $navigationGroup = 'Dynamic Fields';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return DynamicFieldCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('entity_type')->badge(),
            TextColumn::make('internal_key')->searchable(),
            IconColumn::make('is_active')->boolean(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDynamicFieldCategories::route('/'),
            'create' => Pages\CreateDynamicFieldCategory::route('/create'),
            'edit' => Pages\EditDynamicFieldCategory::route('/{record}/edit'),
        ];
    }
}
