<?php

namespace App\Filament\Resources\ReferNames\Schemas;

use App\Enums\ReferNameAccountStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ReferNameForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Refer Name information')->columns(2)->schema([
                TextInput::make('refer_code')->disabled()->dehydrated(false),
                TextInput::make('first_name')->required()->maxLength(100),
                TextInput::make('middle_name')->maxLength(100),
                TextInput::make('last_name')->required()->maxLength(100),
                TextInput::make('full_name')->required()->maxLength(255),
                DatePicker::make('date_of_birth')->native(false),
                TextInput::make('profession')->maxLength(255),
                TextInput::make('additional_profession')->maxLength(255),
                TextInput::make('phone')->tel()->maxLength(40),
                TextInput::make('email')->email()->required()->maxLength(255),
                Select::make('account_status')->options(collect(ReferNameAccountStatus::cases())
                    ->mapWithKeys(fn (ReferNameAccountStatus $status): array => [$status->value => ucfirst($status->value)])
                    ->all())
                    ->default(ReferNameAccountStatus::Inactive->value)
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Account status is controlled by explicit lifecycle actions.'),
            ]),
            Section::make('Private profile documents')->columns(2)->schema([
                FileUpload::make('profile_photo_path')
                    ->disk('local')->directory('refer-names/profile')
                    ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                    ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension()),
                FileUpload::make('signature_path')
                    ->disk('local')->directory('refer-names/signatures')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)
                    ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension()),
                FileUpload::make('original_cv_path')
                    ->disk('local')->directory('refer-names/cv')
                    ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                    ->maxSize(10240)
                    ->getUploadedFileNameForStorageUsing(fn ($file): string => Str::uuid().'.'.$file->guessExtension()),
            ]),
            Section::make('Additional information')->schema([
                RichEditor::make('additional_information'),
                RichEditor::make('profile_notes')->label('Private profile notes'),
            ]),
        ]);
    }
}
