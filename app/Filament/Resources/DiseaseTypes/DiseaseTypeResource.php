<?php

namespace App\Filament\Resources\DiseaseTypes;

use App\Filament\Resources\Concerns\RequiresResourcePermission;
use App\Filament\Resources\DiseaseTypes\Pages\CreateDiseaseType;
use App\Filament\Resources\DiseaseTypes\Pages\EditDiseaseType;
use App\Filament\Resources\DiseaseTypes\Pages\ListDiseaseTypes;
use App\Filament\Resources\DiseaseTypes\Pages\ViewDiseaseType;
use App\Filament\Resources\DiseaseTypes\Schemas\DiseaseTypeForm;
use App\Filament\Resources\DiseaseTypes\Tables\DiseaseTypesTable;
use App\Models\DiseaseType;
use App\Models\User;
use App\Support\Rbac\AuthorizesPermissions;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class DiseaseTypeResource extends Resource
{
    use RequiresResourcePermission;

    protected static ?string $permissionResource = 'disease_types';

    protected static ?string $model = DiseaseType::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationLabel = 'Disease Types';

    protected static string|UnitEnum|null $navigationGroup = 'Medical Records';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return DiseaseTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DiseaseTypesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Disease type details')->columns(2)->schema([
                TextEntry::make('name_en')->label('English name'),
                TextEntry::make('name_bn')->label('Bangla name'),
                TextEntry::make('name_ar')->label('Arabic name'),
                TextEntry::make('slug'),
                TextEntry::make('sort_order'),
                TextEntry::make('is_active')
                    ->label('Active for new assignments')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive'),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiseaseTypes::route('/'),
            'create' => CreateDiseaseType::route('/create'),
            'view' => ViewDiseaseType::route('/{record}'),
            'edit' => EditDiseaseType::route('/{record}/edit'),
        ];
    }

    public static function canDelete(Model $record): bool
    {
        return static::allows('delete')
            && $record instanceof DiseaseType
            && ! $record->patients()->exists();
    }

    protected static function allows(string $action): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && AuthorizesPermissions::check($user, 'admin.access')
            && AuthorizesPermissions::check($user, 'disease_types.'.$action);
    }
}
