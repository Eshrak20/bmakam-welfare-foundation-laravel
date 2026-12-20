<?php

namespace App\Filament\Resources\Donations;

use App\Filament\Resources\Donations\Pages\CreateDonation;
use App\Filament\Resources\Donations\Pages\EditDonation;
use App\Filament\Resources\Donations\Pages\ListDonations;
use App\Filament\Resources\Donations\Pages\ViewDonation;
use App\Models\Donation;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Database\Eloquent\Builder;

class DonationResource extends Resource
{
    protected static ?string $model = Donation::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';
    protected static ?string $navigationLabel = 'Donations';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('donor_name')->required()->maxLength(255), TextInput::make('email')->email()->required()->maxLength(255), TextInput::make('phone')->tel()->maxLength(30), TextInput::make('amount')->numeric()->required()->minValue(0.01), TextInput::make('payment_method')->required()->maxLength(100), TextInput::make('transaction_id')->maxLength(255), Select::make('status')->options(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'])->required()->default('pending'), Textarea::make('message')->columnSpanFull()->maxLength(5000),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([TextColumn::make('donor_name')->searchable()->sortable(), TextColumn::make('email')->searchable(), TextColumn::make('amount')->money('BDT')->sortable(), TextColumn::make('payment_method')->searchable(), TextColumn::make('transaction_id')->searchable(), TextColumn::make('status')->badge(), TextColumn::make('created_at')->dateTime()->sortable()])->filters([SelectFilter::make('status')->options(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected']), SelectFilter::make('payment_method')->options(fn () => Donation::query()->withoutGlobalScopes()->distinct()->pluck('payment_method', 'payment_method')->all()), Filter::make('created_at')->form([DateTimePicker::make('from'), DateTimePicker::make('until')])->query(fn (Builder $query, array $data) => $query->when($data['from'], fn ($q, $date) => $q->where('created_at', '>=', $date))->when($data['until'], fn ($q, $date) => $q->where('created_at', '<=', $date)) )])->recordActions([ViewAction::make(), EditAction::make(), DeleteAction::make()])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
    public static function getPages(): array { return ['index' => ListDonations::route('/'), 'create' => CreateDonation::route('/create'), 'view' => ViewDonation::route('/{record}'), 'edit' => EditDonation::route('/{record}/edit')]; }
}
