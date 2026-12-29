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
            ->description('Images remain private unless each image is explicitly approved.')
            ->schema([
                Repeater::make('images')->relationship('images')->reorderable()->orderColumn('sort_order')
                    ->collapsible()->collapsed()->columnSpanFull()
                    ->schema([
                        FileUpload::make('file_path')->label('Image')->disk('local')->directory('treatment-cases/images')
                            ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(10240)
                            ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension())
                            ->required(),
                        Select::make('image_type')->options([
                            'before' => 'Before treatment',
                            'during' => 'During treatment',
                            'after' => 'After treatment',
                            'other' => 'Other',
                        ])->default('other')->required(),
                        TextInput::make('caption')->maxLength(500),
                        RichEditor::make('description')->columnSpanFull(),
                        TextInput::make('sort_order')->numeric()->minValue(0)->default(0)->required(),
                        Toggle::make('is_active')->default(true),
                        Toggle::make('is_public')->label('Make image eligible for public access')->default(false),
                        Toggle::make('public_approved')->label('Approve this image for public display')->default(false),
                    ]),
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
