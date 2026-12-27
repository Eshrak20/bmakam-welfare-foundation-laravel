<?php

namespace App\Filament\Resources\Addresses;

use App\Filament\Resources\Addresses\Pages\CreateAddress;
use App\Filament\Resources\Addresses\Pages\EditAddress;
use App\Filament\Resources\Addresses\Pages\ListAddresses;
use App\Models\Address;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AddressResource extends Resource
{
    protected static ?string $model = Address::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Addresses';

    protected static string|\UnitEnum|null $navigationGroup = 'Site Content';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Basic information')
                ->description('Identify this location within the foundation website.')
                ->schema([
                    TextInput::make('label')
                        ->label('Address label')
                        ->placeholder('e.g. Head Office')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('street')
                        ->placeholder('e.g. 12 Green Road')
                        ->maxLength(255),
                ])
                ->columns(2),

            Section::make('Multilingual address')
                ->description('Provide the full address in each supported language.')
                ->schema([
                    RichEditor::make('address_en')
                        ->label('Address (English)')
                        ->placeholder('Enter the complete English address...')
                        ->required()
                        ->minHeight('220px')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                        ->columnSpanFull(),
                    RichEditor::make('address_bn')
                        ->label('Address (বাংলা)')
                        ->placeholder('সম্পূর্ণ বাংলা ঠিকানা লিখুন...')
                        ->required()
                        ->minHeight('220px')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                        ->columnSpanFull(),
                    RichEditor::make('address_ar')
                        ->label('Address (العربية)')
                        ->placeholder('أدخل عنوان المكتب بالكامل...')
                        ->required()
                        ->minHeight('220px')
                        ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                        ->columnSpanFull(),
                ]),

            Section::make('Contact information')
                ->description('Optional contact details displayed alongside this address.')
                ->schema([
                    TextInput::make('phone')
                        ->tel()
                        ->placeholder('+880 1XXX-XXXXXX')
                        ->maxLength(30),
                    TextInput::make('email')
                        ->email()
                        ->placeholder('office@example.org')
                        ->maxLength(255),
                ])
                ->columns(2),

            Section::make('Display settings')
                ->description('Control ordering and whether this address is public.')
                ->schema([
                    TextInput::make('sort_order')
                        ->label('Sort order')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required()
                        ->helperText('Lower numbers appear first.'),
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->onIcon('heroicon-m-check')
                        ->offIcon('heroicon-m-x-mark')
                        ->onColor('success')
                        ->offColor('gray')
                        ->helperText('Inactive addresses are hidden from the public footer API.')
                        ->inline(false),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (Address $record): string => static::getUrl('edit', ['record' => $record]))
            ->modifyQueryUsing(fn (Builder $query) => $query->orderBy('sort_order')->orderBy('id'))
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('label')->searchable()->sortable()->weight('medium'),
                TextColumn::make('street')->searchable()->sortable()->placeholder('—')->toggleable(),
                TextColumn::make('phone')->searchable()->copyable()->copyMessage('Phone copied')->placeholder('—'),
                TextColumn::make('email')->searchable()->copyable()->copyMessage('Email copied')->placeholder('—'),
                TextColumn::make('sort_order')->label('Sort order')->sortable()->alignEnd(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->icon(fn (bool $state): string => $state ? 'heroicon-m-check-circle' : 'heroicon-m-minus-circle'),
                ToggleColumn::make('is_active')
                    ->label('Active')
                    ->onColor('success')
                    ->offColor('gray')
                    ->onIcon('heroicon-m-check')
                    ->offIcon('heroicon-m-x-mark')
                    ->authorize(fn (Address $record): bool => auth()->user()?->can('update', $record) ?? false),
                TextColumn::make('created_at')->label('Created')->dateTime('M j, Y g:i A')->sortable()->since(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ])
            ->emptyStateHeading('No addresses yet')
            ->emptyStateDescription('Create an office or organizational address to display in the public footer.')
            ->emptyStateIcon('heroicon-o-map-pin');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAddresses::route('/'),
            'create' => CreateAddress::route('/create'),
            'edit' => EditAddress::route('/{record}/edit'),
        ];
    }
}
