<?php

namespace App\Filament\Resources\Patients\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PatientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Patient identification')->columns(2)->schema([
                TextInput::make('patient_code')->label('Patient ID')->disabled()->dehydrated(false)
                    ->helperText('Generated automatically when the record is saved.'),
                TextInput::make('full_name')->label('Legal name (private)')->required()->maxLength(255),
                DatePicker::make('date_of_birth')->label('Date of birth (private)')->native(false),
                TextInput::make('age')->label('Age (private)')->numeric()->minValue(0)->maxValue(125),
                Select::make('gender')->label('Gender (private)')->options([
                    'female' => 'Female',
                    'male' => 'Male',
                    'other' => 'Other',
                    'undisclosed' => 'Undisclosed',
                ]),
                Select::make('preferred_language')->options(['en' => 'English', 'bn' => 'Bangla', 'ar' => 'Arabic']),
                Toggle::make('is_active')->default(true),
            ]),
            Section::make('Private contact information')
                ->description('Confidential. Never included in public case-study responses.')
                ->columns(2)->schema([
                    TextInput::make('phone')->tel()->maxLength(40),
                    TextInput::make('email')->email()->maxLength(255),
                    Textarea::make('address')->rows(3)->columnSpanFull(),
                    Select::make('blood_group')->options([
                        'A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-',
                        'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-',
                    ]),
                ]),
            Section::make('Medical and emergency information')
                ->description('Private clinical information for authorized staff only.')
                ->columns(2)->schema([
                    Textarea::make('medical_history')->rows(4)->columnSpanFull(),
                    Textarea::make('allergies')->rows(3)->columnSpanFull(),
                    TextInput::make('emergency_contact_name')->label('Emergency contact name'),
                    TextInput::make('emergency_contact_phone')->label('Emergency contact phone')->tel(),
                    Textarea::make('internal_notes')->label('Internal notes')->rows(4)->columnSpanFull(),
                ]),
            Section::make('Private patient photograph')->schema([
                FileUpload::make('photograph_path')
                    ->disk('local')->directory('patients/photographs')->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension())
                    ->helperText('Stored privately. This image is never exposed in public APIs.')
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
