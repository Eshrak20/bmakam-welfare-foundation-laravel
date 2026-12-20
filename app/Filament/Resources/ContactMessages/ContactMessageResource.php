<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\CreateContactMessage;
use App\Filament\Resources\ContactMessages\Pages\EditContactMessage;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Models\ContactMessage;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkAction;
use Illuminate\Support\Collection;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static string|\UnitEnum|null $navigationGroup = 'Inbox';
    protected static ?string $navigationLabel = 'Contact messages';
    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = ContactMessage::query()->withoutGlobalScopes()->where('status', 'unread')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact details')
                ->description('Keep the sender information clear and easy to scan.')
                ->schema([
                    TextInput::make('name')->placeholder('e.g. Rahim Ahmed')->required()->maxLength(255),
                    TextInput::make('email')->placeholder('name@example.com')->email()->required()->maxLength(255),
                    TextInput::make('phone')->placeholder('+880 1XXX-XXXXXX')->tel()->maxLength(30),
                    TextInput::make('subject')->placeholder('What is this message about?')->required()->maxLength(255),
                ])->columns(2),
            Section::make('Message')
                ->schema([
                    Select::make('status')->options(['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied'])->required()->default('unread'),
                    Textarea::make('message')->placeholder('Write the message here...')->required()->rows(6)->maxLength(10000),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Message details')
                ->schema([
                    TextEntry::make('name')->label('From')->weight('bold'),
                    TextEntry::make('email')->copyable(),
                    TextEntry::make('phone')->placeholder('Not provided'),
                    TextEntry::make('subject')->weight('bold'),
                    TextEntry::make('status')->badge()->color(fn (string $state): string => match ($state) {
                        'unread' => 'warning',
                        'replied' => 'info',
                        default => 'success',
                    }),
                    TextEntry::make('created_at')->dateTime('M j, Y g:i A'),
                    TextEntry::make('message')->label('Message')->prose()->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ToggleColumn::make('is_read')
                    ->label('Read')
                    ->getStateUsing(fn (ContactMessage $record): bool => $record->status !== 'unread')
                    ->updateStateUsing(function (ContactMessage $record, bool $state): bool {
                        $record->update(['status' => $state ? 'read' : 'unread']);

                        return $state;
                    })
                    ->onColor('success')
                    ->offColor('warning')
                    ->onIcon('heroicon-m-envelope-open')
                    ->offIcon('heroicon-m-envelope')
                    ->authorize(fn (ContactMessage $record): bool => auth()->user()?->can('update', $record) ?? false),
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->searchable()->copyable()->copyMessage('Email copied'),
                TextColumn::make('subject')->searchable()->sortable()->limit(45),
                TextColumn::make('status')->badge()->colors([
                    'warning' => 'unread',
                    'success' => 'read',
                    'info' => 'replied',
                ])->icons([
                    'heroicon-m-envelope' => 'unread',
                    'heroicon-m-envelope-open' => 'read',
                    'heroicon-m-check-badge' => 'replied',
                ]),
                TextColumn::make('created_at')->dateTime('M j, Y g:i A')->sortable()->since(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied']),
            ])
            ->recordActions([ViewAction::make()->modalWidth('3xl'), EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markAsRead')->label('Mark as read')->icon('heroicon-o-envelope-open')->color('success')->action(fn (Collection $records) => $records->each->update(['status' => 'read'])),
                    BulkAction::make('markAsUnread')->label('Mark as unread')->icon('heroicon-o-envelope')->color('warning')->action(fn (Collection $records) => $records->each->update(['status' => 'unread'])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
    public static function getPages(): array { return ['index' => ListContactMessages::route('/'), 'create' => CreateContactMessage::route('/create'), 'view' => ViewContactMessage::route('/{record}'), 'edit' => EditContactMessage::route('/{record}/edit')]; }
}
