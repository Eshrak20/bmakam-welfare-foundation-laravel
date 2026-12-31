<?php

namespace App\Filament\Resources\ReferNames;

use App\Filament\Resources\Concerns\RequiresResourcePermission;
use App\Filament\Resources\ReferNames\Schemas\ReferNameForm;
use App\Models\ReferName;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ReferNameResource extends Resource
{
    use RequiresResourcePermission;

    protected static ?string $permissionResource = 'refer_names';

    protected static ?string $model = ReferName::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Refer Names';

    protected static string|UnitEnum|null $navigationGroup = 'Refer Name Management';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return ReferNameForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('refer_code')->searchable(),
                TextColumn::make('full_name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('account_status')->badge(),
                TextColumn::make('profile_completion')->suffix('%'),
            ])
            ->filters([
                SelectFilter::make('account_status')->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                    'suspended' => 'Suspended',
                    'revoked' => 'Revoked',
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReferNames::route('/'),
            'create' => Pages\CreateReferName::route('/create'),
            'edit' => Pages\EditReferName::route('/{record}/edit'),
        ];
    }
}
