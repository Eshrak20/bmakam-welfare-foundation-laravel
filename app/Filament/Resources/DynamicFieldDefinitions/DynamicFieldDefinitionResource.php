<?php

namespace App\Filament\Resources\DynamicFieldDefinitions;

use App\Filament\Resources\Concerns\RequiresDynamicFieldManagement;
use App\Filament\Resources\DynamicFieldDefinitions\Schemas\DynamicFieldDefinitionForm;
use App\Models\DynamicFieldDefinition;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DynamicFieldDefinitionResource extends Resource
{
    use RequiresDynamicFieldManagement;

    protected static ?string $model = DynamicFieldDefinition::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationLabel = 'Field Definitions';

    protected static string|UnitEnum|null $navigationGroup = 'Dynamic Fields';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return DynamicFieldDefinitionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('entity_type')->badge(),
            TextColumn::make('internal_key')->searchable(),
            TextColumn::make('field_type')->badge(),
            IconColumn::make('is_required')->boolean(),
            IconColumn::make('is_active')->boolean(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDynamicFieldDefinitions::route('/'),
            'create' => Pages\CreateDynamicFieldDefinition::route('/create'),
            'edit' => Pages\EditDynamicFieldDefinition::route('/{record}/edit'),
        ];
    }
}
