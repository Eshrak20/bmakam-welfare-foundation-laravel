<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Concerns\RequiresResourcePermission;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    use RequiresResourcePermission;

    protected static ?string $model = Role::class;
    protected static ?string $permissionResource = 'roles';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|UnitEnum|null $navigationGroup = 'Access Control';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Role')->schema([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->disabled(fn (?Role $record): bool => $record?->name === config('rbac.super_admin_role'))
                    ->unique(ignoreRecord: true),
                TextInput::make('guard_name')
                    ->default(config('rbac.guard'))
                    ->disabled()
                    ->dehydrated(),
                Select::make('permissions')
                    ->relationship('permissions', 'name', fn (Builder $query): Builder => $query
                        ->where('guard_name', config('rbac.guard'))
                        ->orderBy('name'))
                    ->multiple()
                    ->preload()
                    ->searchable(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('permissions.name')->badge(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\Roles\Pages\ListRoles::route('/'),
            'create' => \App\Filament\Resources\Roles\Pages\CreateRole::route('/create'),
            'edit' => \App\Filament\Resources\Roles\Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
