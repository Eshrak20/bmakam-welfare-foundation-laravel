<?php

namespace App\Filament\Resources\MediaAlbums\Schemas;

use App\Models\MediaAlbum;
use App\Models\MediaAlbumImage;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class MediaAlbumForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->description('Category, localized album titles and publication settings.')
                    ->columns(2)
                    ->schema([
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name_en', fn ($query) => $query->where('is_active', true)->orderBy('sort_order'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Choose the public category that owns this album.')
                            ->columnSpanFull(),
                        TextInput::make('title_en')
                            ->label('English album title')
                            ->placeholder('e.g. Winter Clothing Distribution 2026')
                            ->helperText('Optional; titles may remain blank.')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set, Get $get) => blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),
                        TextInput::make('title_bn')
                            ->label('Bangla album title')
                            ->placeholder('যেমন: শীতবস্ত্র বিতরণ ২০২৬'),
                        TextInput::make('title_ar')
                            ->label('Arabic album title')
                            ->placeholder('مثال: توزيع الملابس الشتوية')
                            ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        TextInput::make('slug')
                            ->placeholder('winter-clothing-distribution-2026')
                            ->helperText('Optional; a unique fallback slug is generated when every title is blank.')
                            ->alphaDash()
                            ->unique(table: MediaAlbum::class, column: 'slug', ignoreRecord: true),
                        Toggle::make('is_featured')
                            ->label('Featured album')
                            ->default(false),
                        TextInput::make('sort_order')
                            ->label('Sort order')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        ToggleButtons::make('status')
                            ->label('Publication status')
                            ->options([
                                'draft' => 'Draft',
                                'published' => 'Published',
                                'archived' => 'Archived',
                            ])
                            ->icons([
                                'draft' => 'heroicon-o-pencil',
                                'published' => 'heroicon-o-check-circle',
                                'archived' => 'heroicon-o-archive-box',
                            ])
                            ->colors([
                                'draft' => 'gray',
                                'published' => 'success',
                                'archived' => 'warning',
                            ])
                            ->default('draft')
                            ->inline()
                            ->required()
                            ->live(),
                    ]),
                Section::make('Event Information')
                    ->description('Optional details about the activity, date and location.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('event_name_en')->label('Event name (English)')->placeholder('e.g. Winter Clothing Distribution 2026'),
                        TextInput::make('event_name_bn')->label('Event name (Bangla)')->placeholder('যেমন: শীতবস্ত্র বিতরণ ২০২৬'),
                        TextInput::make('event_name_ar')->label('Event name (Arabic)')->placeholder('مثال: توزيع الملابس الشتوية')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        DatePicker::make('event_date')->label('Event date')->native(false),
                        TextInput::make('location_en')->label('Location (English)')->placeholder('e.g. Narsingdi, Bangladesh'),
                        TextInput::make('location_bn')->label('Location (Bangla)')->placeholder('যেমন: নরসিংদী, বাংলাদেশ'),
                        TextInput::make('location_ar')->label('Location (Arabic)')->placeholder('مثال: نارسينغدي، بنغلاديش')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        TextInput::make('district')->label('District')->placeholder('e.g. Narsingdi'),
                        TextInput::make('upazila')->label('Upazila')->placeholder('e.g. Raipura'),
                    ]),
                Tabs::make('Album descriptions')
                    ->tabs([
                        Tab::make('English')->schema([
                            RichEditor::make('description_en')
                                ->label('Description (English)')
                                ->placeholder('Describe the activity, its purpose, participants and outcomes...')
                                ->helperText('Include respectful public information without sensitive beneficiary details.')
                                ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                ->columnSpanFull(),
                        ]),
                        Tab::make('বাংলা')->schema([
                            RichEditor::make('description_bn')
                                ->label('বিবরণ (বাংলা)')
                                ->placeholder('কার্যক্রমের উদ্দেশ্য, অংশগ্রহণকারী ও ফলাফল সম্পর্কে লিখুন...')
                                ->helperText('সুবিধাভোগী ব্যক্তির সংবেদনশীল তথ্য প্রকাশ এড়িয়ে চলুন।')
                                ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                ->columnSpanFull(),
                        ]),
                        Tab::make('العربية')->schema([
                            RichEditor::make('description_ar')
                                ->label('الوصف (العربية)')
                                ->placeholder('صف النشاط والغرض والمشاركين والنتائج...')
                                ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                                ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                ->columnSpanFull(),
                        ]),
                    ]),
                Section::make('Album Cover')
                    ->description('Choose a custom cover. Otherwise the first album photograph is used.')
                    ->schema([
                        FileUpload::make('cover_image')
                            ->disk('public')
                            ->directory('media/albums/covers')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->imageEditor()
                            ->helperText('Optional custom cover image. Maximum 5 MB.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Photo Management')
                    ->description('Upload, reorder and describe the photographs in this album.')
                    ->schema([
                        Repeater::make('images')
                            ->relationship('images')
                            ->label('Photographs')
                            ->columnSpanFull()
                            ->required(fn (Get $get): bool => $get('status') === 'published')
                            ->minItems(fn (Get $get): int => $get('status') === 'published' ? 1 : 0)
                            ->reorderable()
                            ->reorderableWithDragAndDrop()
                            ->orderColumn('sort_order')
                            ->afterDelete(function (MediaAlbumImage $image): void {
                                $album = $image->album()->first();

                                if ($album && $album->cover_image === $image->image) {
                                    $album->updateQuietly(['cover_image' => null]);
                                }

                                $image->forceDelete();
                            })
                            ->collapsible()
                            ->collapsed()
                            ->itemLabel(fn (array $state): ?string => $state['caption_en'] ?: $state['alt_en'] ?: 'Album photograph')
                            ->addActionLabel('Add photograph')
                            ->schema([
                                FileUpload::make('image')
                                    ->label('Photograph')
                                    ->disk('public')
                                    ->directory('media/albums/originals')
                                    ->image()
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->maxSize(10240)
                                    ->imageEditor()
                                    ->required()
                                    ->helperText('A valid JPG, PNG or WebP image is required. Maximum 10 MB.')
                                    ->columnSpanFull(),
                                TextInput::make('caption_en')->label('Caption (English)')->placeholder('e.g. Volunteers distributing clothing'),
                                TextInput::make('caption_bn')->label('Caption (Bangla)')->placeholder('যেমন: স্বেচ্ছাসেবকেরা শীতবস্ত্র বিতরণ করছেন'),
                                TextInput::make('caption_ar')->label('Caption (Arabic)')->placeholder('مثال: المتطوعون يوزعون الملابس')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                                TextInput::make('alt_en')->label('Alt text (English)')->placeholder('Describe the photograph for screen readers'),
                                TextInput::make('alt_bn')->label('Alt text (Bangla)')->placeholder('ছবিটির জন্য বাংলা অল্ট টেক্সট'),
                                TextInput::make('alt_ar')->label('Alt text (Arabic)')->placeholder('الوصف البديل للصورة')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                                TextInput::make('credit')->label('Photographer / Image credit')->placeholder('e.g. B-MAKAM Media Team'),
                            ]),
                    ]),
            ]);
    }
}
