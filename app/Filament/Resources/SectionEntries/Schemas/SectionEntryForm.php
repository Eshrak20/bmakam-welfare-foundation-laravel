<?php

namespace App\Filament\Resources\SectionEntries\Schemas;

use App\Enums\Sections\SectionEntryStatus;
use App\Models\SectionEntry;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SectionEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Basic information')
                ->description('Select the section and existing media category.')
                ->columns(2)
                ->schema([
                    Select::make('section_id')
                        ->label('Section')
                        ->relationship('section', 'title_en', fn ($query) => $query->active()->orderBy('sort_order'))
                        ->searchable()->preload()->required()
                        ->helperText('Select the section this content belongs to.')
                        ->live(),
                    Select::make('media_category_id')
                        ->label('Media category')
                        ->relationship('mediaCategory', 'name_en', fn ($query) => $query->where('is_active', true)->orderBy('sort_order'))
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->name_en ?: $record->name_bn ?: $record->slug)
                        ->searchable()->preload()->required()
                        ->helperText('Search and select an existing active media category.'),
                    TextInput::make('title_en')
                        ->label('English title')
                        ->placeholder('e.g. Education for All')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set, $get) => blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),
                    TextInput::make('slug')
                        ->placeholder('Automatically generated from the English title')
                        ->required()
                        ->alphaDash(),
                ]),
            Section::make('Cover image')
                ->schema([
                    FileUpload::make('cover_image')
                        ->disk('public')
                        ->directory('media/section-entries/covers')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->imageEditor()
                        ->helperText('Separate from gallery images. Maximum 5 MB.')
                        ->columnSpanFull(),
                ]),
            Section::make('Publishing and visibility')
                ->columns(2)
                ->schema([
                    ToggleButtons::make('status')
                        ->label('Publication status')
                        ->options([
                            SectionEntryStatus::Draft->value => 'Draft',
                            SectionEntryStatus::Published->value => 'Published',
                            SectionEntryStatus::Archived->value => 'Archived',
                        ])
                        ->default(SectionEntryStatus::Draft->value)
                        ->inline()->required(),
                    TextInput::make('sort_order')->label('Display order')->numeric()->minValue(0)->default(0)->required(),
                    Toggle::make('is_active')->label('Active')->default(true),
                    Toggle::make('show_on_home')->label('Show on homepage')->default(true),
                    Toggle::make('is_featured')->label('Featured on homepage')->default(false),
                ]),
            SectionContentSchema::tabs()->columnSpanFull(),
            SectionGallerySchema::section(),
        ]);
    }
}
