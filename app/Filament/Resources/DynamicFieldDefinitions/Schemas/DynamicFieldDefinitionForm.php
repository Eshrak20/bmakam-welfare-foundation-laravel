<?php

namespace App\Filament\Resources\DynamicFieldDefinitions\Schemas;

use App\Enums\DynamicFieldType;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DynamicFieldDefinitionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Field definition')->columns(2)->schema([
                Select::make('entity_type')->options([
                    'doctor' => 'Doctor',
                    'refer_name' => 'Refer Name',
                    'patient' => 'Patient',
                ])->required()->live(),
                Select::make('category_id')->relationship('category', 'internal_key')->searchable()->preload(),
                Select::make('group_id')->relationship('group', 'internal_key')->searchable()->preload(),
                TextInput::make('internal_key')->required()->alphaDash()->maxLength(100),
                Select::make('field_type')->options(collect(DynamicFieldType::cases())
                    ->mapWithKeys(fn (DynamicFieldType $type): array => [$type->value => str($type->value)->replace('_', ' ')->title()->toString()])
                    ->all())->required()->live(),
                Toggle::make('is_required')->default(false),
                Toggle::make('is_active')->default(true),
                KeyValue::make('labels')->label('Label translations (en, bn, ar)')->required()
                    ->keyLabel('Locale')->valueLabel('Label'),
                KeyValue::make('descriptions')->label('Description translations (en, bn, ar)')
                    ->keyLabel('Locale')->valueLabel('Description'),
                KeyValue::make('placeholders')->label('Placeholder translations (en, bn, ar)')
                    ->keyLabel('Locale')->valueLabel('Placeholder'),
                KeyValue::make('help_text')->label('Help text translations (en, bn, ar)')
                    ->keyLabel('Locale')->valueLabel('Help text'),
                TextInput::make('min_value')->numeric(),
                TextInput::make('max_value')->numeric(),
                TagsInput::make('validation_rules')->label('Additional validation rules'),
                KeyValue::make('default_value')->label('Default values')->keyLabel('Locale')->valueLabel('Value'),
                KeyValue::make('conditional_rules')->label('Conditional rules')
                    ->helperText('Use other field keys as keys. Supported operators: equals, not_equals, in, not_empty, empty.'),
                KeyValue::make('permissions')->label('Field permissions')
                    ->helperText('Configure view, edit, and role access keys.'),
                Toggle::make('public_api_visible')->label('Public API visibility')->default(false),
                Toggle::make('public_api_approved')->label('Explicitly approved for public API')->default(false),
                TextInput::make('sort_order')->numeric()->minValue(0)->default(0)->required(),
                Repeater::make('options')
                    ->relationship()
                    ->schema([
                        TextInput::make('internal_value')->required()->maxLength(255),
                        KeyValue::make('labels')->label('Option translations')->required()
                            ->keyLabel('Locale')->valueLabel('Label'),
                        TextInput::make('sort_order')->numeric()->minValue(0)->default(0)->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible(fn ($get): bool => in_array($get('field_type'), [
                        DynamicFieldType::Select->value,
                        DynamicFieldType::MultiSelect->value,
                        DynamicFieldType::Radio->value,
                    ], true)),
            ]),
        ]);
    }
}
