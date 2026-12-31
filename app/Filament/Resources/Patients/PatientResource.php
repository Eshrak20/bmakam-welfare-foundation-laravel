<?php

namespace App\Filament\Resources\Patients;

use App\Filament\Resources\Concerns\RequiresResourcePermission;
use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\Pages\EditPatient;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Filament\Resources\Patients\Tables\PatientsTable;
use App\Models\DiseaseType;
use App\Models\Patient;
use App\Models\User;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PatientResource extends Resource
{
    use RequiresResourcePermission;

    protected static ?string $permissionResource = 'patients';

    protected static ?string $model = Patient::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Patients';

    protected static string|UnitEnum|null $navigationGroup = 'Medical Records';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return PatientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PatientsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Patient details')->columns(2)->schema([
                TextEntry::make('patient_code')->label('Patient ID'),
                TextEntry::make('full_name')->label('Name'),
                TextEntry::make('date_of_birth')->date()->placeholder('Not provided'),
                TextEntry::make('age')->placeholder('Not provided'),
                TextEntry::make('gender')->placeholder('Not provided'),
                TextEntry::make('phone')->placeholder('Not provided'),
                TextEntry::make('email')->placeholder('Not provided'),
                TextEntry::make('disease_types')
                    ->label('Disease types')
                    ->state(fn (Patient $record): string => $record->diseaseTypes
                        ->map(fn (DiseaseType $diseaseType): string => implode(' / ', [
                            $diseaseType->name_en,
                            $diseaseType->name_bn,
                            $diseaseType->name_ar,
                        ]))
                        ->implode(', '))
                    ->placeholder('None'),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\TreatmentCasesRelationManager::class];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        return $query->accessibleBy($user)->with('diseaseTypes');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPatients::route('/'),
            'create' => CreatePatient::route('/create'),
            'view' => Pages\ViewPatient::route('/{record}'),
            'edit' => EditPatient::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
