<?php

namespace App\Filament\Resources\TreatmentCases\Schemas;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\TreatmentCase;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TreatmentCaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Case details')->columns(2)->schema([
                TextInput::make('case_code')->label('Case ID')->disabled()->dehydrated(false),
                Select::make('patient_id')->relationship('patient', 'full_name', fn ($query) => $query->where('is_active', true))
                    ->searchable()->preload()->required()->live()
                    ->placeholder('Select the patient for this case.')
                    ->afterStateUpdated(fn ($state, callable $set) => $set(
                        'public_display_name',
                        $state ? Patient::query()->whereKey($state)->value('full_name') : null,
                    )),
                TextInput::make('title')->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set, $get) => blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->required()->alphaDash()
                    ->unique(table: TreatmentCase::class, column: 'slug', ignoreRecord: true),
                DatePicker::make('treatment_start_date')->native(false),
                DatePicker::make('treatment_end_date')->native(false)->afterOrEqual('treatment_start_date'),
                TextInput::make('sort_order')->numeric()->minValue(0)->default(0)->required(),
                Select::make('refer_name_id')
                    ->label('Referred by (Refer Name)')
                    ->relationship('referName', 'full_name', fn ($query) => $query->where('account_status', 'active'))
                    ->searchable()
                    ->preload()
                    ->placeholder('No Refer Name'),
                ToggleButtons::make('status')->options([
                    'draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived',
                ])->default('draft')->inline()->required(),
                Toggle::make('is_active')->default(true),
                Toggle::make('is_featured')->default(false),
            ]),
            Section::make('Doctors')->description('Add one or more existing doctors. Duplicate assignments are rejected.')
                ->schema([
                    Repeater::make('doctor_assignments')->label('Treatment team')->defaultItems(1)->minItems(1)->required()
                        ->reorderable()->reorderableWithDragAndDrop()->columnSpanFull()
                        ->schema([
                            Select::make('doctor_id')->label('Doctor')
                                ->searchable()
                                ->getSearchResultsUsing(fn (string $search): array => Doctor::query()
                                    ->active()
                                    ->where(fn ($query) => $query->where('full_name', 'like', "%{$search}%")
                                        ->orWhere('doctor_code', 'like', "%{$search}%")
                                        ->orWhere('specialty', 'like', "%{$search}%"))
                                    ->orderBy('full_name')->limit(50)->get()
                                    ->mapWithKeys(fn (Doctor $doctor) => [$doctor->id => "{$doctor->full_name} ({$doctor->doctor_code})"])
                                    ->all())
                                ->getOptionLabelUsing(fn ($value): ?string => ($doctor = Doctor::query()->find($value))
                                    ? "{$doctor->full_name} ({$doctor->doctor_code})"
                                    : null)
                                ->required(),
                            TextInput::make('role')->label('Role / contribution')->maxLength(255),
                        ]),
                ]),
            ...TreatmentCaseContentSchema::sections(),
            TreatmentCaseMediaSchema::images(),
            TreatmentCaseMediaSchema::documents(),
            Section::make('Consent and public identity')->columns(2)->schema([
                Select::make('consent_status')->options([
                    'pending' => 'Pending',
                    'consented' => 'Consented',
                    'revoked' => 'Revoked',
                ])->default('pending')->required()->live(),
                DatePicker::make('consent_at')->label('Consent recorded at')->native(false)->displayFormat('Y-m-d'),
                RichEditor::make('consent_notes')->columnSpanFull(),
                FileUpload::make('consent_document_path')->label('Consent document (private)')
                    ->disk('local')->directory('treatment-cases/consent')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->maxSize(10240),
                Select::make('public_identity_type')->options([
                    'anonymous' => 'Anonymous patient',
                    'alias' => 'Approved alias',
                    'approved_name' => 'Approved display name',
                ])->default('anonymous')->required()->live(),
                TextInput::make('public_display_name')->label('Public display name / alias')->maxLength(255)
                    ->helperText('Automatically filled from the selected patient. You can edit this before publication.'),
                Toggle::make('public_name_approved')->label('Approve this public display name')->default(true),
                Toggle::make('publish_patient_age')->label('Approve age for public display')->default(true),
                Toggle::make('publish_patient_gender')->label('Approve gender for public display')->default(true),
                Toggle::make('publication_approved')->label('Publication approved')
                    ->disabled()->dehydrated(false)
                    ->helperText('Use the explicit Approve publication action after consent is recorded.'),
                TextInput::make('publication_approved_at')->label('Publication approved at')->disabled()->dehydrated(false),
                Toggle::make('public_disease_types_approved')
                    ->label('Public patient disease types approved')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Disease details remain private until explicitly approved by an authorized reviewer.'),
                TextInput::make('public_disease_types_approved_at')
                    ->label('Disease disclosure approved at')
                    ->disabled()
                    ->dehydrated(false),
                DatePicker::make('published_at')->native(false),
            ]),
            Section::make('Private PDF and audit status')->columns(2)->schema([
                TextInput::make('pdf_generated_at')->disabled()->dehydrated(false),
                TextInput::make('pdf_outdated_at')->disabled()->dehydrated(false),
            ]),
        ]);
    }
}
