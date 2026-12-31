<?php

namespace App\Filament\Resources\DynamicFieldGroups\Schemas;

use App\Models\DynamicFieldDefinition;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DynamicFieldGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Repeatable field group')->columns(2)->schema([
                Select::make('entity_type')->options([
                    'doctor' => 'Doctor',
                    'refer_name' => 'Refer Name',
                    'patient' => 'Patient',
                ])->required()->live(),
                Select::make('category_id')->relationship('category', 'internal_key')
                    ->searchable()->preload(),
                TextInput::make('internal_key')->required()->alphaDash()->maxLength(100),
                KeyValue::make('label')->label('Label translations (en, bn, ar)')->required()
                    ->keyLabel('Locale')->valueLabel('Label'),
                KeyValue::make('description')->label('Description translations (en, bn, ar)')
                    ->keyLabel('Locale')->valueLabel('Description'),
                Toggle::make('repeatable')->default(true),
                Toggle::make('is_active')->default(true),
                KeyValue::make('conditional_rules')->label('Conditional rules')
                    ->helperText('Rules use field keys as keys; supported operators are equals, not_equals, in, not_empty, and empty.'),
                TextInput::make('sort_order')->numeric()->minValue(0)->default(0)->required(),
                Select::make('fields')
                    ->label('Fields in this group')
                    ->multiple()
                    ->relationship()
                    ->getOptionLabelFromRecordUsing(fn (DynamicFieldDefinition $record): string => $record->internal_key)
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
