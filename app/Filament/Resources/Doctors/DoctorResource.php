<?php

namespace App\Filament\Resources\Doctors;

use App\Filament\Resources\Doctors\Pages\CreateDoctor;
use App\Filament\Resources\Doctors\Pages\EditDoctor;
use App\Filament\Resources\Doctors\Pages\ListDoctors;
use App\Filament\Resources\Doctors\Schemas\DoctorForm;
use App\Filament\Resources\Doctors\Tables\DoctorsTable;
use App\Models\Doctor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class DoctorResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'doctors';
    protected static ?string $model = Doctor::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'Doctors';
    protected static string|UnitEnum|null $navigationGroup = 'Medical Records';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema { return DoctorForm::configure($schema); }
    public static function table(Table $table): Table { return DoctorsTable::configure($table); }
    public static function getRelations(): array { return [RelationManagers\TreatmentCasesRelationManager::class]; }
    public static function getPages(): array
    {
        return [
            'index' => ListDoctors::route('/'),
            'create' => CreateDoctor::route('/create'),
            'edit' => EditDoctor::route('/{record}/edit'),
        ];
    }
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
