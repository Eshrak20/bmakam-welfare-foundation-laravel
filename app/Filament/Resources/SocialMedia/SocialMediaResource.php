<?php

namespace App\Filament\Resources\SocialMedia;

use App\Filament\Resources\SocialMedia\Pages\CreateSocialMedia;
use App\Filament\Resources\SocialMedia\Pages\EditSocialMedia;
use App\Filament\Resources\SocialMedia\Pages\ListSocialMedia;
use App\Models\SocialMedia;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class SocialMediaResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'sections';
    protected static ?string $model = SocialMedia::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-share';

    protected static ?string $navigationLabel = 'Social media';

    protected static string|\UnitEnum|null $navigationGroup = 'Site Content';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Social media information')
                ->description('Configure a platform link for the public website footer.')
                ->schema([
                    TextInput::make('platform')
                        ->placeholder('e.g. Facebook')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('icon')
                        ->label('React icon component')
                        ->placeholder('e.g. FaFacebook')
                        ->maxLength(255)
                        ->regex('/^(Fa[A-Z][A-Za-z0-9]*)$/')
                        ->helperText('Use an approved React Icons component identifier. The frontend maps these names to approved React Icons components; arbitrary component names are not executed. Examples: FaFacebook, FaInstagram, FaYoutube, FaLinkedin, FaWhatsapp, FaXTwitter'),
                    TextInput::make('url')
                        ->label('Profile URL')
                        ->url()
                        ->placeholder('https://facebook.com/bmakam')
                        ->required()
                        ->maxLength(2048),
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
                        ->helperText('Inactive links are hidden from the public footer API.')
                        ->inline(false),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (SocialMedia $record): string => static::getUrl('edit', ['record' => $record]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('platform')->searchable()->sortable()->weight('medium'),
                TextColumn::make('icon')->label('Icon')->placeholder('—')->copyable(),
                TextColumn::make('url')
                    ->label('URL')
                    ->searchable()
                    ->limit(55)
                    ->tooltip(fn (?string $state): ?string => $state)
                    ->url(fn (?string $state): ?string => $state)
                    ->openUrlInNewTab(),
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
                    ->authorize(fn (SocialMedia $record): bool => auth()->user()?->can('update', $record) ?? false),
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
            ->emptyStateHeading('No social media links yet')
            ->emptyStateDescription('Add a social media platform to display links in the public footer.')
            ->emptyStateIcon('heroicon-o-share');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSocialMedia::route('/'),
            'create' => CreateSocialMedia::route('/create'),
            'edit' => EditSocialMedia::route('/{record}/edit'),
        ];
    }
}
