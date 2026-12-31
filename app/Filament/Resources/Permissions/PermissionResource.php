<?php

namespace App\Filament\Resources\Permissions;

use App\Filament\Resources\Concerns\RequiresResourcePermission;
use App\Support\Rbac\PermissionRegistry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Permission;
use UnitEnum;

class PermissionResource extends Resource
{
    use RequiresResourcePermission;

    protected static ?string $model = Permission::class;
    protected static ?string $permissionResource = 'permissions';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';
    protected static string|UnitEnum|null $navigationGroup = 'Access Control';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),
            TextInput::make('guard_name')
                ->default(config('rbac.guard'))
                ->disabled()
                ->dehydrated(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('guard_name')->label('Guard')->searchable()->sortable(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\Permissions\Pages\ListPermissions::route('/'),
            'create' => \App\Filament\Resources\Permissions\Pages\CreatePermission::route('/create'),
            'edit' => \App\Filament\Resources\Permissions\Pages\EditPermission::route('/{record}/edit'),
        ];
    }

    public static function syncAction(): Action
    {
        return Action::make('syncPermissions')
            ->label('Sync Permissions')
            ->icon('heroicon-o-arrow-path')
            ->visible(fn (): bool => auth()->user()?->can('permissions.manage') ?? false)
            ->requiresConfirmation()
            ->action(function (): void {
                $result = app(PermissionRegistry::class)->sync();

                Notification::make()
                    ->title("{$result['created']} new permission(s) synced")
                    ->body("{$result['total']} discovered permissions are registered.")
                    ->success()
                    ->send();
            });
    }
}
