<?php

namespace App\Filament\Resources\PatientReferrals;

use App\Models\PatientReferral;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PatientReferralResource extends Resource
{
    protected static ?string $model = PatientReferral::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-top-right-on-square';
    protected static ?string $navigationLabel = 'Referrals';
    protected static string|UnitEnum|null $navigationGroup = 'Refer Name Management';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema { return $schema->components([]); }

    public static function table(Table $table): Table
    {
        return $table->columns([
            \Filament\Tables\Columns\TextColumn::make('patient.full_name')->label('Patient')->searchable(),
            \Filament\Tables\Columns\TextColumn::make('referral_source')->badge(),
            \Filament\Tables\Columns\TextColumn::make('referName.full_name')->label('Refer Name'),
            \Filament\Tables\Columns\TextColumn::make('social_media_platform_snapshot')->label('Social Media'),
            \Filament\Tables\Columns\TextColumn::make('referral_date')->date(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPatientReferrals::route('/')];
    }
}
