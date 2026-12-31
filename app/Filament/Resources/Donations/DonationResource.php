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
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class DonationResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'donations';
    protected static ?string $model = Donation::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';
    protected static ?string $navigationLabel = 'Donations';
    protected static string|\UnitEnum|null $navigationGroup = 'Operations';
    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = Donation::query()->withoutGlobalScopes()->where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Donation details')
                ->description('Capture the donor and payment information in a compact layout.')
                ->schema([
                    TextInput::make('donor_name')->placeholder('e.g. Ayesha Rahman')->maxLength(255),
                    TextInput::make('email')->placeholder('name@example.com')->email()->maxLength(255),
                    TextInput::make('phone')->placeholder('+880 1XXX-XXXXXX')->tel()->maxLength(30),
                    TextInput::make('amount')->placeholder('e.g. 5000')->numeric()->prefix('BDT')->required()->minValue(0.01),
                    Select::make('payment_method')
                        ->label('Payment method')
                        ->options(fn (): array => [
                            'bkash' => 'bKash',
                            'nagad' => 'Nagad',
                            'rocket' => 'Rocket',
                            'bank_transfer' => 'Bank transfer',
                            'cash' => 'Cash',
                            'card' => 'Card',
                            'other' => 'Other',
                        ])
                        ->searchable()
                        ->native(false)
                        ->placeholder('Choose a payment method')
                        ->required(),
                    TextInput::make('transaction_id')->placeholder('Optional reference or transaction ID')->maxLength(255),
                    Select::make('status')->options(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'])->required()->default('pending'),
                    Textarea::make('message')->placeholder('Optional note about this donation...')->rows(4)->columnSpanFull()->maxLength(5000),
                ])->columns(2),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Donation summary')
                ->schema([
                    TextEntry::make('donor_name')->label('Donor')->weight('bold'),
                    TextEntry::make('amount')->money('BDT')->weight('bold'),
                    TextEntry::make('email')->copyable(),
                    TextEntry::make('phone')->placeholder('Not provided'),
                    TextEntry::make('payment_method')->label('Payment method')->badge(),
                    TextEntry::make('transaction_id')->label('Transaction ID')->placeholder('Not provided')->copyable(),
                    TextEntry::make('status')->badge()->color(fn (string $state): string => match ($state) {
                        'verified' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                    TextEntry::make('created_at')->dateTime('M j, Y g:i A'),
                    TextEntry::make('message')->label('Note')->placeholder('No note provided')->prose()->columnSpanFull(),
                ])->columns(2),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('donor_name')->searchable()->sortable()->weight('medium'),
            TextColumn::make('email')->searchable()->copyable()->copyMessage('Email copied'),
            TextColumn::make('amount')->money('BDT')->sortable(),
            SelectColumn::make('payment_method')
                ->label('Payment method')
                ->options(['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'card' => 'Card', 'other' => 'Other'])
                ->selectablePlaceholder(false)
                ->authorize(fn (Donation $record): bool => auth()->user()?->can('update', $record) ?? false),
            SelectColumn::make('status')
                ->options(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'])
                ->selectablePlaceholder(false)
                ->authorize(fn (Donation $record): bool => auth()->user()?->can('update', $record) ?? false),
            TextColumn::make('transaction_id')->searchable()->placeholder('—'),
            TextColumn::make('created_at')->dateTime('M j, Y g:i A')->sortable()->since(),
        ])->filters([SelectFilter::make('status')->options(['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected']), SelectFilter::make('payment_method')->options(fn () => Donation::query()->withoutGlobalScopes()->distinct()->pluck('payment_method', 'payment_method')->all()), Filter::make('created_at')->form([DateTimePicker::make('from'), DateTimePicker::make('until')])->query(fn (Builder $query, array $data) => $query->when($data['from'], fn ($q, $date) => $q->where('created_at', '>=', $date))->when($data['until'], fn ($q, $date) => $q->where('created_at', '<=', $date)) )])->recordActions([ViewAction::make()->modalWidth('3xl'), EditAction::make(), DeleteAction::make()])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
    public static function getPages(): array { return ['index' => ListDonations::route('/'), 'create' => CreateDonation::route('/create'), 'view' => ViewDonation::route('/{record}'), 'edit' => EditDonation::route('/{record}/edit')]; }
}
