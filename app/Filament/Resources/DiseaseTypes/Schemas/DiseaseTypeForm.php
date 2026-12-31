<?php

namespace App\Filament\Resources\DiseaseTypes\Schemas;

use App\Models\DiseaseType;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DiseaseTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Disease type names')->columns(2)->schema([
                TextInput::make('name_en')
                    ->label('English name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, $get) => blank($get('slug'))
                        ? $set('slug', Str::slug((string) $state))
                        : null),
                TextInput::make('name_bn')
                    ->label('Bangla name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('name_ar')
                    ->label('Arabic name')
                    ->required()
                    ->maxLength(255)
                    ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                TextInput::make('slug')
                    ->required()
                    ->alphaDash()
                    ->unique(table: DiseaseType::class, column: 'slug', ignoreRecord: true),
                TextInput::make('sort_order')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Active for new patient assignments')
                    ->default(true),
            ]),
        ]);
    }
}
