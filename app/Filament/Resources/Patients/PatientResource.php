<?php

namespace App\Filament\Resources\Patients;

use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\Pages\EditPatient;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Filament\Resources\Patients\Tables\PatientsTable;
use App\Models\Patient;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\Concerns\RequiresResourcePermission;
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

    public static function form(Schema $schema): Schema { return PatientForm::configure($schema); }
    public static function table(Table $table): Table { return PatientsTable::configure($table); }
    public static function getRelations(): array { return [RelationManagers\TreatmentCasesRelationManager::class]; }
    public static function getPages(): array
    {
        return [
            'index' => ListPatients::route('/'),
            'create' => CreatePatient::route('/create'),
            'edit' => EditPatient::route('/{record}/edit'),
        ];
    }
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
