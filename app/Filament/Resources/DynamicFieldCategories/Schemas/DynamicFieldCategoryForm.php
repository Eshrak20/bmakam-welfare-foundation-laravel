<?php

namespace App\Filament\Resources\DynamicFieldCategories\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DynamicFieldCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Category')->columns(2)->schema([
                Select::make('entity_type')->options([
                    'doctor' => 'Doctor',
                    'refer_name' => 'Refer Name',
                    'patient' => 'Patient',
                ])->required(),
                TextInput::make('internal_key')->required()->alphaDash()->maxLength(100),
                KeyValue::make('name')->label('Name translations (en, bn, ar)')->required()
                    ->keyLabel('Locale')->valueLabel('Name'),
                KeyValue::make('description')->label('Description translations (en, bn, ar)')
                    ->keyLabel('Locale')->valueLabel('Description'),
                Toggle::make('is_active')->default(true),
                TextInput::make('sort_order')->numeric()->minValue(0)->default(0)->required(),
            ]),
        ]);
    }
}
