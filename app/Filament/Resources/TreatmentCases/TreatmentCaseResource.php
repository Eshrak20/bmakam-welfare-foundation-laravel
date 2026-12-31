<?php

namespace App\Filament\Resources\TreatmentCases;

use App\Filament\Resources\TreatmentCases\Pages\CreateTreatmentCase;
use App\Filament\Resources\TreatmentCases\Pages\EditTreatmentCase;
use App\Filament\Resources\TreatmentCases\Pages\ListTreatmentCases;
use App\Filament\Resources\TreatmentCases\Schemas\TreatmentCaseForm;
use App\Filament\Resources\TreatmentCases\Tables\TreatmentCasesTable;
use App\Models\TreatmentCase;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class TreatmentCaseResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'treatment_cases';
    protected static ?string $model = TreatmentCase::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Treatment Cases';
    protected static string|UnitEnum|null $navigationGroup = 'Medical Records';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema { return TreatmentCaseForm::configure($schema); }
    public static function table(Table $table): Table { return TreatmentCasesTable::configure($table); }
    public static function getRelations(): array { return []; }
    public static function getPages(): array
    {
        return [
            'index' => ListTreatmentCases::route('/'),
            'create' => CreateTreatmentCase::route('/create'),
            'edit' => EditTreatmentCase::route('/{record}/edit'),
        ];
    }
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
