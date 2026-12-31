<?php

namespace App\Filament\Resources\ReferNameApplications;

use App\Models\ReferNameApplication;
use App\Filament\Resources\Concerns\RequiresResourcePermission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class ReferNameApplicationResource extends Resource
{
    use RequiresResourcePermission;

    protected static ?string $permissionResource = 'refer_name_applications';
    protected static ?string $model = ReferNameApplication::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';
    protected static ?string $navigationLabel = 'Refer Name Applications';
    protected static string|UnitEnum|null $navigationGroup = 'Refer Name Management';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return \App\Filament\Resources\ReferNameApplications\Tables\ReferNameApplicationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReferNameApplications::route('/'),
            'view' => Pages\ViewReferNameApplication::route('/{record}'),
        ];
    }
}
