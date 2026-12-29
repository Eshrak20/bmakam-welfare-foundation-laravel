<?php

namespace App\Filament\Resources\Sections\Schemas;

use App\Models\Section;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section as FormSection;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            FormSection::make('Section details')
                ->description('Create a reusable dynamic content group.')
                ->columns(2)
                ->schema([
                    TextInput::make('title_en')
                        ->label('English title')
                        ->placeholder('e.g. Programs')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set, $get) => blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),
                    TextInput::make('title_bn')
                        ->label('Bangla title')
                        ->placeholder('যেমন: কার্যক্রম')
                        ->maxLength(255),
                    TextInput::make('title_ar')
                        ->label('Arabic title')
                        ->placeholder('مثال: البرامج')
                        ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                        ->maxLength(255),
                    TextInput::make('slug')
                        ->placeholder('Automatically generated from the English title')
                        ->required()
                        ->alphaDash()
                        ->unique(table: Section::class, column: 'slug', ignoreRecord: true),
                    TextInput::make('sort_order')
                        ->label('Display order')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                    Toggle::make('is_active')->label('Active')->default(true),
                    Toggle::make('show_on_home')->label('Show on homepage')->default(true),
                ]),
            FileUpload::make('image')
                ->label('Section cover image')
                ->disk('public')
                ->directory('media/sections')
                ->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->imageEditor()
                ->helperText('Optional. JPG, PNG or WebP. Maximum 5 MB.')
                ->columnSpanFull(),
            Tabs::make('Section descriptions')
                ->tabs([
                    Tab::make('English')->schema([
                        RichEditor::make('description_en')
                            ->label('Description (English)')
                            ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo'])
                            ->columnSpanFull(),
                    ]),
                    Tab::make('Bangla')->schema([
                        RichEditor::make('description_bn')
                            ->label('Description (Bangla)')
                            ->extraInputAttributes(['lang' => 'bn'])
                            ->toolbarButtons(['bold', 'italic', 'underline', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->columnSpanFull(),
                    ]),
                    Tab::make('Arabic')->schema([
                        RichEditor::make('description_ar')
                            ->label('Description (Arabic)')
                            ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                            ->toolbarButtons(['bold', 'italic', 'underline', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->columnSpanFull(),
                    ]),
                ]),
        ]);
    }
}
