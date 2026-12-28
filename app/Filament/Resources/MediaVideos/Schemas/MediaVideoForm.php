<?php

namespace App\Filament\Resources\MediaVideos\Schemas;

use App\Models\MediaVideo;
use App\Services\MediaService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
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
use Illuminate\Support\HtmlString;

class MediaVideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->description('Localized title, source type and publication settings.')
                    ->columns(2)
                    ->schema([
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name_en', fn ($query) => $query->where('is_active', true)->orderBy('sort_order'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('A video belongs to one active public category.')
                            ->columnSpanFull(),
                        TextInput::make('title_en')
                            ->label('English title')
                            ->placeholder('e.g. Winter Clothing Distribution 2026')
                            ->helperText('Optional; titles may remain blank.')
                            ->live(onBlur: true),
                        TextInput::make('title_bn')
                            ->label('Bangla title')
                            ->placeholder('যেমন: শীতবস্ত্র বিতরণ ২০২৬'),
                        TextInput::make('title_ar')
                            ->label('Arabic title')
                            ->placeholder('مثال: توزيع الملابس الشتوية')
                            ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        TextInput::make('slug')
                            ->placeholder('winter-clothing-distribution-2026')
                            ->helperText('A unique fallback slug is generated when every title is blank.')
                            ->alphaDash()
                            ->unique(table: MediaVideo::class, column: 'slug', ignoreRecord: true),
                        ToggleButtons::make('video_type')
                            ->label('Video source')
                            ->options([
                                'youtube' => 'YouTube',
                                'uploaded' => 'Uploaded Video',
                            ])
                            ->icons([
                                'youtube' => 'heroicon-o-play',
                                'uploaded' => 'heroicon-o-arrow-up-tray',
                            ])
                            ->default('youtube')
                            ->inline()
                            ->required()
                            ->live(),
                        ToggleButtons::make('status')
                            ->label('Publication status')
                            ->options([
                                'draft' => 'Draft',
                                'published' => 'Published',
                                'archived' => 'Archived',
                            ])
                            ->default('draft')
                            ->inline()
                            ->required()
                            ->live(),
                        Toggle::make('is_featured')
                            ->label('Featured video')
                            ->default(false),
                        TextInput::make('sort_order')
                            ->label('Sort order')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                    ]),
                Section::make('YouTube Video')
                    ->visible(fn (Get $get): bool => $get('video_type') === 'youtube')
                    ->columns(2)
                    ->schema([
                        TextInput::make('video_url')
                            ->label('YouTube URL')
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->helperText('Supports YouTube watch, youtu.be and Shorts URLs.')
                            ->required(fn (Get $get): bool => $get('video_type') === 'youtube')
                            ->rules([
                                fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                    if (filled($value) && ! app(MediaService::class)->extractYouTubeId((string) $value)) {
                                        $fail('Enter a valid YouTube watch, youtu.be or Shorts URL.');
                                    }
                                },
                            ])
                            ->live(onBlur: true)
                            ->columnSpanFull(),
                        Placeholder::make('youtube_preview')
                            ->label('Thumbnail preview')
                            ->content(function (Get $get): HtmlString {
                                $id = app(MediaService::class)->extractYouTubeId((string) $get('video_url'));
                                if (! $id) {
                                    return new HtmlString('<span class="text-gray-500">Enter a valid YouTube URL to preview the thumbnail.</span>');
                                }

                                $thumb = 'https://img.youtube.com/vi/'.rawurlencode($id).'/hqdefault.jpg';

                                return new HtmlString('<div><img src="'.e($thumb).'" alt="YouTube thumbnail" style="max-width:320px;border-radius:.5rem;"><p>Video ID: '.e($id).'</p></div>');
                            })
                            ->columnSpanFull(),
                    ]),
                Section::make('Uploaded Video')
                    ->visible(fn (Get $get): bool => $get('video_type') === 'uploaded')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('video_path')
                            ->label('Video file')
                            ->disk('public')
                            ->directory('media/videos')
                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                            ->maxSize(524288)
                            ->required(fn (Get $get): bool => $get('video_type') === 'uploaded')
                            ->helperText('MP4, WebM or MOV. Maximum 512 MB.')
                            ->downloadable()
                            ->columnSpanFull(),
                        FileUpload::make('thumbnail')
                            ->label('Manual thumbnail')
                            ->disk('public')
                            ->directory('media/videos/thumbnails')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->helperText('Optional thumbnail when server-side video processing is unavailable.')
                            ->columnSpanFull(),
                        TextInput::make('duration')
                            ->label('Duration (seconds)')
                            ->placeholder('e.g. 180')
                            ->numeric()
                            ->minValue(0),
                    ]),
                Section::make('Event Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('event_name_en')->label('Event name (English)')->placeholder('e.g. Annual Winter Relief Campaign'),
                        TextInput::make('event_name_bn')->label('Event name (Bangla)')->placeholder('যেমন: বার্ষিক শীতকালীন সহায়তা কার্যক্রম'),
                        TextInput::make('event_name_ar')->label('Event name (Arabic)')->placeholder('مثال: حملة الشتاء السنوية')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        DatePicker::make('event_date')->label('Event date')->native(false),
                        TextInput::make('location_en')->label('Location (English)')->placeholder('e.g. Narsingdi, Bangladesh'),
                        TextInput::make('location_bn')->label('Location (Bangla)')->placeholder('যেমন: নরসিংদী, বাংলাদেশ'),
                        TextInput::make('location_ar')->label('Location (Arabic)')->placeholder('مثال: نارسينغدي، بنغلاديش')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                    ]),
                Tabs::make('Video descriptions')
                    ->tabs([
                        Tab::make('English')->schema([
                            RichEditor::make('description_en')
                                ->label('Description (English)')
                                ->placeholder('Describe the video, its purpose, participants and outcomes...')
                                ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                ->columnSpanFull(),
                        ]),
                        Tab::make('বাংলা')->schema([
                            RichEditor::make('description_bn')
                                ->label('বিবরণ (বাংলা)')
                                ->placeholder('ভিডিওটির উদ্দেশ্য, অংশগ্রহণকারী ও ফলাফল সম্পর্কে লিখুন...')
                                ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                ->columnSpanFull(),
                        ]),
                        Tab::make('العربية')->schema([
                            RichEditor::make('description_ar')
                                ->label('الوصف (العربية)')
                                ->placeholder('صف الغرض والمشاركين والنتائج...')
                                ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                                ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                                ->columnSpanFull(),
                        ]),
                    ]),
            ]);
    }
}
