<?php

namespace App\Filament\Resources\MediaCategories\Schemas;

use App\Models\MediaCategory;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MediaCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General Information')
                    ->description('Names, display settings and category image.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name_en')
                            ->label('English category name')
                            ->placeholder('e.g. Winter Clothing Distribution')
                            ->helperText('Used as the primary public name.')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set, $get) => blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),
                        TextInput::make('name_bn')
                            ->label('Bangla category name')
                            ->placeholder('যেমন: শীতবস্ত্র বিতরণ')
                            ->helperText('English and Bangla names are required.')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name_ar')
                            ->label('Arabic category name')
                            ->placeholder('مثال: توزيع الملابس الشتوية')
                            ->helperText('Optional. Leave blank if an accurate translation is unavailable.')
                            ->maxLength(255)
                            ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        TextInput::make('slug')
                            ->placeholder('winter-clothing-distribution')
                            ->helperText('Generated from the English name and automatically kept unique.')
                            ->required()
                            ->alphaDash()
                            ->unique(table: MediaCategory::class, column: 'slug', ignoreRecord: true),
                        FileUpload::make('image')
                            ->label('Category image')
                            ->disk('public')
                            ->directory('media/categories')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->imageEditor()
                            ->helperText('JPG, PNG or WebP. Maximum 5 MB.')
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Sort order')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_featured')
                            ->label('Featured')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
                Tabs::make('Multilingual descriptions')
                    ->tabs([
                        Tab::make('English')
                            ->schema([
                                RichEditor::make('description_en')
                                    ->label('Description (English)')
                                    ->placeholder('Describe the category, its purpose and the activities included...')
                                    ->helperText('Optional public description for English visitors.')
                                    ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('বাংলা')
                            ->schema([
                                RichEditor::make('description_bn')
                                    ->label('বিবরণ (বাংলা)')
                                    ->placeholder('এই ক্যাটাগরির কার্যক্রম, উদ্দেশ্য ও অন্তর্ভুক্ত উদ্যোগ সম্পর্কে লিখুন...')
                                    ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('العربية')
                            ->schema([
                                RichEditor::make('description_ar')
                                    ->label('الوصف (العربية)')
                                    ->placeholder('اكتب وصف الفئة والأنشطة المشمولة...')
                                    ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                                    ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
