<?php

namespace App\Filament\Resources\TreatmentCases\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

class TreatmentCaseMediaSchema
{
    public static function images(): Section
    {
        return Section::make('Treatment images')
            ->description('Upload multiple images at once. The shared details and public-visibility settings below apply to every image. Images remain private unless approved.')
            ->columns(2)
            ->schema([
                FileUpload::make('image_files')->label('Treatment images')
                    ->disk('local')->directory('treatment-cases/images')->visibility('private')
                    ->multiple()->reorderable()->maxFiles(30)->maxSize(10240)
                    ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension())
                    ->preventFilePathTampering()
                    ->columnSpanFull(),
                Select::make('image_type')->options([
                    'before' => 'Before treatment',
                    'during' => 'During treatment',
                    'after' => 'After treatment',
                    'other' => 'Other',
                ])->default('other')->required(),
                RichEditor::make('caption')->label('Shared image caption')->columnSpanFull(),
                RichEditor::make('image_description')->label('Shared image description')->columnSpanFull(),
                Toggle::make('images_are_active')->label('Images are active')->default(true),
                Toggle::make('images_are_public')->label('Make images eligible for public access')->default(false),
                Toggle::make('images_are_public_approved')->label('Approve images for public display')->default(false),
            ]);
    }

    public static function documents(): Section
    {
        return Section::make('Supporting documents')
            ->description('Uploaded medical reports are private by default and are never included in the generated case-study PDF.')
            ->schema([
                Repeater::make('documents')->relationship('documents')->reorderable()->orderColumn('sort_order')
                    ->collapsible()->collapsed()->columnSpanFull()
                    ->schema([
                        FileUpload::make('file_path')->label('File')->disk('local')->directory('treatment-cases/documents')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.ms-excel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            ])
                            ->maxSize(25600)
                            ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension())
                            ->required(),
                        TextInput::make('title')->required()->maxLength(255),
                        TextInput::make('original_filename')->label('Original filename')->maxLength(255),
                        TextInput::make('mime_type')->hidden()->dehydrated(),
                        TextInput::make('file_size')->hidden()->numeric()->dehydrated(),
                        TextInput::make('document_type')->label('Document type')->placeholder('e.g. medical_report')->default('other')->required(),
                        RichEditor::make('description')->columnSpanFull(),
                        TextInput::make('sort_order')->numeric()->minValue(0)->default(0)->required(),
                        Toggle::make('is_active')->default(true),
                        Toggle::make('is_public')->label('Allow public download')->default(false),
                        Toggle::make('public_approved')->label('Approve public download')->default(false),
                    ]),
            ]);
    }
}
