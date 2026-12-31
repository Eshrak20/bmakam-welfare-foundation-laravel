<?php

namespace App\Filament\Resources\SectionEntries;

use App\Filament\Resources\SectionEntries\Pages\CreateSectionEntry;
use App\Filament\Resources\SectionEntries\Pages\EditSectionEntry;
use App\Filament\Resources\SectionEntries\Pages\ListSectionEntries;
use App\Filament\Resources\SectionEntries\Schemas\SectionEntryForm;
use App\Filament\Resources\SectionEntries\Tables\SectionEntriesTable;
use App\Models\SectionEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class SectionEntryResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'sections';
    protected static ?string $model = SectionEntry::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Section Entries';
    protected static string|UnitEnum|null $navigationGroup = 'Site Content';
    protected static ?int $navigationSort = 16;

    public static function form(Schema $schema): Schema
    {
        return SectionEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SectionEntriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSectionEntries::route('/'),
            'create' => CreateSectionEntry::route('/create'),
            'edit' => EditSectionEntry::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
