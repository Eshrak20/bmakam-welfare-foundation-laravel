<?php

namespace App\Filament\Resources\SectionEntries\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class SectionGallerySchema
{
    public static function section(): Section
    {
        return Section::make('Gallery')
            ->description('Upload and organize multiple images for this entry.')
            ->schema([
                Repeater::make('images')
                    ->relationship('images')
                    ->label('Section gallery')
                    ->reorderable()
                    ->reorderableWithDragAndDrop()
                    ->orderColumn('sort_order')
                    ->collapsible()
                    ->collapsed()
                    ->itemLabel(fn (array $state): ?string => $state['caption_en'] ?: 'Section image')
                    ->addActionLabel('Add gallery image')
                    ->columnSpanFull()
                    ->schema([
                        FileUpload::make('image')
                            ->label('Gallery image')
                            ->disk('public')
                            ->directory('media/section-entries/gallery')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(10240)
                            ->imageEditor()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('caption_en')->label('Caption (English)')->placeholder('Enter a meaningful image caption...'),
                        TextInput::make('caption_bn')->label('Caption (Bangla)')->placeholder('ছবির জন্য অর্থপূর্ণ ক্যাপশন লিখুন...'),
                        TextInput::make('caption_ar')->label('Caption (Arabic)')->placeholder('أدخل تعليقاً معتبراً للصورة')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                        RichEditor::make('description_en')->label('Description (English)')
                            ->placeholder('Describe what is happening in this image...')
                            ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->columnSpanFull(),
                        RichEditor::make('description_bn')->label('Description (Bangla)')
                            ->extraInputAttributes(['lang' => 'bn'])
                            ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->columnSpanFull(),
                        RichEditor::make('description_ar')->label('Description (Arabic)')
                            ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                            ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->columnSpanFull(),
                        TextInput::make('sort_order')->label('Display order')->numeric()->minValue(0)->default(0)->required(),
                        Toggle::make('is_active')->label('Active')->default(true),
                    ]),
            ]);
    }
}
