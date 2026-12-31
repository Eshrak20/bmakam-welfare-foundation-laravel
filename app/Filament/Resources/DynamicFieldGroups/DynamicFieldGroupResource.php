<?php

namespace App\Filament\Resources\DynamicFieldGroups;

use App\Filament\Resources\Concerns\RequiresDynamicFieldManagement;
use App\Filament\Resources\DynamicFieldGroups\Schemas\DynamicFieldGroupForm;
use App\Models\DynamicFieldGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DynamicFieldGroupResource extends Resource
{
    use RequiresDynamicFieldManagement;

    protected static ?string $model = DynamicFieldGroup::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Field Groups';

    protected static string|UnitEnum|null $navigationGroup = 'Dynamic Fields';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return DynamicFieldGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('entity_type')->badge(),
            TextColumn::make('internal_key')->searchable(),
            IconColumn::make('repeatable')->boolean(),
            IconColumn::make('is_active')->boolean(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDynamicFieldGroups::route('/'),
            'create' => Pages\CreateDynamicFieldGroup::route('/create'),
            'edit' => Pages\EditDynamicFieldGroup::route('/{record}/edit'),
        ];
    }
}
