<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Models\DiseaseType;
use App\Models\Patient;
use App\Services\PatientDiseaseTypeService;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Patient identification')->columns(2)->schema([
                TextInput::make('patient_code')->label('Patient ID')->disabled()->dehydrated(false)
                    ->helperText('Generated automatically when the record is saved.'),
                TextInput::make('full_name')->label('Legal name (private)')->required()->maxLength(255),
                DatePicker::make('date_of_birth')
                    ->label('Date of birth (private)')
                    ->native(false)
                    ->maxDate(now())
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set) => $set(
                        'age',
                        filled($state) ? Carbon::parse($state)->age : null,
                    )),
                TextInput::make('age')
                    ->label('Age (private)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(125)
                    ->step(1)
                    ->rules(['integer'])
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set): void {
                        if (! filled($state)) {
                            $set('date_of_birth', null);

                            return;
                        }

                        $age = filter_var($state, FILTER_VALIDATE_INT);
                        if ($age === false || $age < 0 || $age > 125) {
                            return;
                        }

                        $set('date_of_birth', today()->subYearsNoOverflow($age)->toDateString());
                    }),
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
                    RichEditor::make('address')->columnSpanFull(),
                    Select::make('blood_group')->options([
                        'A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-',
                        'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-',
                    ]),
                ]),
            Section::make('Medical and emergency information')
                ->description('Private clinical information for authorized staff only.')
                ->columns(2)->schema([
                    RichEditor::make('medical_history')->columnSpanFull(),
                    RichEditor::make('allergies')->columnSpanFull(),
                    TextInput::make('emergency_contact_name')->label('Emergency contact name'),
                    TextInput::make('emergency_contact_phone')->label('Emergency contact phone')->tel(),
                    RichEditor::make('internal_notes')->label('Internal notes')->columnSpanFull(),
                ]),
            Section::make('Disease types')
                ->description('Confidential medical information. Only active types can be newly assigned.')
                ->schema([
                    Select::make('diseaseTypes')
                        ->label('Disease types')
                        ->relationship(
                            name: 'diseaseTypes',
                            titleAttribute: 'name_en',
                            modifyQueryUsing: function (Builder $query, ?Patient $record): Builder {
                                $currentIds = $record?->diseaseTypes->modelKeys() ?? [];

                                return $query->where(fn (Builder $query) => $query
                                    ->where('is_active', true)
                                    ->when($currentIds !== [], fn (Builder $query) => $query->orWhereKey($currentIds)));
                            },
                        )
                        ->getOptionLabelFromRecordUsing(fn (DiseaseType $record): string => implode(' / ', [
                            $record->name_en,
                            $record->name_bn,
                            $record->name_ar,
                        ]))
                        ->multiple()
                        ->searchable(['name_en', 'name_bn', 'name_ar'])
                        ->preload()
                        ->rule(function (Select $component): Closure {
                            return function (string $_attribute, mixed $value, Closure $fail) use ($component): void {
                                try {
                                    app(PatientDiseaseTypeService::class)->validatedIds(
                                        $component->getRecord(),
                                        \is_array($value) ? $value : [],
                                    );
                                } catch (ValidationException $exception) {
                                    $fail($exception->errors()['disease_type_ids'][0]);
                                }
                            };
                        }),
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
