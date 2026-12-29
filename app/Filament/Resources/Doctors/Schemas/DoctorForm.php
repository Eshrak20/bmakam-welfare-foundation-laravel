<?php

namespace App\Filament\Resources\Doctors\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DoctorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Doctor identification')->columns(2)->schema([
                TextInput::make('doctor_code')->label('Doctor ID')->disabled()->dehydrated(false)
                    ->helperText('Generated automatically when the record is saved.'),
                TextInput::make('full_name')->required()->maxLength(255),
                TextInput::make('specialty')->maxLength(255),
                TextInput::make('designation')->maxLength(255),
                Toggle::make('is_active')->default(true),
                Toggle::make('public_profile_approved')
                    ->label('Approve professional profile for public display')
                    ->helperText('Public name, qualifications and professional biography are hidden until approved.')
                    ->default(false),
            ]),
            Section::make('Professional information')->columns(2)->schema([
                Textarea::make('qualifications')->rows(2),
                TextInput::make('medical_registration_number')->label('Registration number (private)'),
                TextInput::make('workplace')->label('Hospital / workplace'),
                KeyValue::make('languages')->label('Languages')->keyLabel('Language')->valueLabel('Level / notes'),
                Textarea::make('professional_biography')->rows(5)->columnSpanFull(),
            ]),
            Section::make('Official contact information')
                ->description('Shown publicly only after separate contact approval.')
                ->columns(2)->schema([
                    TextInput::make('official_phone')->tel(),
                    TextInput::make('official_email')->email(),
                    Textarea::make('chamber_address')->rows(3)->columnSpanFull(),
                    Toggle::make('public_contact_approved')
                        ->label('Approve official contact details for public display')
                        ->default(false),
                ]),
            Section::make('Profile photograph')->schema([
                FileUpload::make('profile_image_path')->disk('local')->directory('doctors/profile')
                    ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                    ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension())
                    ->helperText('Stored privately. Public access requires profile approval.')
                    ->columnSpanFull(),
            ]),
            Section::make('Private personal information')
                ->description('Never included in public doctor resources.')
                ->columns(2)->schema([
                    TextInput::make('personal_phone')->tel(),
                    TextInput::make('personal_email')->email(),
                    Textarea::make('personal_address')->rows(3)->columnSpanFull(),
                    Textarea::make('internal_notes')->rows(4)->columnSpanFull(),
                ]),
        ]);
    }
}
