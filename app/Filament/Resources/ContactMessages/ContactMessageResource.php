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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    public static function form(Schema $schema): Schema { return $schema->components([TextInput::make('name')->required()->maxLength(255), TextInput::make('email')->email()->required()->maxLength(255), TextInput::make('phone')->tel()->maxLength(30), TextInput::make('subject')->required()->maxLength(255), Select::make('status')->options(['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied'])->required()->default('unread'), Textarea::make('message')->required()->columnSpanFull()->maxLength(10000)]); }
    public static function table(Table $table): Table { return $table->defaultSort('created_at', 'desc')->columns([TextColumn::make('name')->searchable()->sortable(), TextColumn::make('email')->searchable(), TextColumn::make('subject')->searchable()->sortable(), TextColumn::make('status')->badge(), TextColumn::make('created_at')->dateTime()->sortable()])->filters([SelectFilter::make('status')->options(['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied'])])->recordActions([ViewAction::make(), EditAction::make(), DeleteAction::make()])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]); }
    public static function getPages(): array { return ['index' => ListContactMessages::route('/'), 'create' => CreateContactMessage::route('/create'), 'view' => ViewContactMessage::route('/{record}'), 'edit' => EditContactMessage::route('/{record}/edit')]; }
}
