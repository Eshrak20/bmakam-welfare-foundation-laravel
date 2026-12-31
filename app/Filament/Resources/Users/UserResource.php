<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Concerns\RequiresResourcePermission;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UserResource extends Resource
{
    use RequiresResourcePermission;

    protected static ?string $model = User::class;
    protected static ?string $permissionResource = 'users';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|UnitEnum|null $navigationGroup = 'Access Control';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                Toggle::make('is_active')->label('Active')->default(true),
                Toggle::make('email_authentication_enabled')->label('Email verification enabled')->default(true),
            ])->columns(2),
            Section::make('Authorization')->schema([
                Select::make('roles')
                    ->relationship('roles', 'name', fn (Builder $query): Builder => $query
                        ->where('guard_name', config('rbac.guard'))
                        ->when(
                            ! auth()->user()?->hasRole(config('rbac.super_admin_role')),
                            fn (Builder $query): Builder => $query->where('name', '!=', config('rbac.super_admin_role')),
                        )
                        ->orderBy('name'))
                    ->multiple()
                    ->preload()
                    ->disabled(fn (): bool => ! auth()->user()?->can('users.assign_roles')),
                Select::make('permissions')
                    ->relationship('permissions', 'name', fn (Builder $query): Builder => $query
                        ->where('guard_name', config('rbac.guard'))
                        ->orderBy('name'))
                    ->multiple()
                    ->preload()
                    ->disabled(fn (): bool => ! auth()->user()?->can('users.manage_permissions')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('email')->searchable()->copyable(),
            TextColumn::make('roles.name')->badge(),
            IconColumn::make('is_active')->boolean()->label('Active'),
            IconColumn::make('email_authentication_enabled')->boolean()->label('MFA'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\Users\Pages\ListUsers::route('/'),
            'create' => \App\Filament\Resources\Users\Pages\CreateUser::route('/create'),
            'edit' => \App\Filament\Resources\Users\Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
