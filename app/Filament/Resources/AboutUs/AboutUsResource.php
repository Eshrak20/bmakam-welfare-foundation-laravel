<?php

namespace App\Filament\Resources\AboutUs;

use App\Filament\Resources\AboutUs\Pages\CreateAboutUs;
use App\Filament\Resources\AboutUs\Pages\EditAboutUs;
use App\Filament\Resources\AboutUs\Pages\ListAboutUs;
use App\Models\AboutUs;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class AboutUsResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'sections';
    protected static ?string $model = AboutUs::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-information-circle';

    protected static ?string $navigationLabel = 'About Us';

    protected static string|UnitEnum|null $navigationGroup = 'Site Content';

    protected static ?int $navigationSort = 13;

    public static function canCreate(): bool
    {
        return ! AboutUs::query()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Translations')->tabs([
                Tab::make('English 🇬🇧')->schema([
                    RichEditor::make('title.en')->label('Title (English)')->required()->columnSpanFull(),
                    RichEditor::make('description.en')->label('Organization description (English)')->required()->columnSpanFull()->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo']),
                    TextInput::make('mission_title.en')->label('Mission title (English)')->required(),
                    RichEditor::make('mission_description.en')->label('Mission description (English)')->required()->columnSpanFull(),
                    TextInput::make('vision_title.en')->label('Vision title (English)')->required(),
                    RichEditor::make('vision_description.en')->label('Vision description (English)')->required()->columnSpanFull(),
                ]),
                Tab::make('বাংলা 🇧🇩')->schema([
                    RichEditor::make('title.bn')->label('শিরোনাম (বাংলা)')->extraInputAttributes(['lang' => 'bn'])->columnSpanFull(),
                    RichEditor::make('description.bn')->label('প্রতিষ্ঠানের বিবরণ (বাংলা)')->extraInputAttributes(['lang' => 'bn'])->columnSpanFull(),
                    TextInput::make('mission_title.bn')->label('মিশনের শিরোনাম'),
                    RichEditor::make('mission_description.bn')->label('মিশনের বিবরণ')->columnSpanFull(),
                    TextInput::make('vision_title.bn')->label('ভিশনের শিরোনাম'),
                    RichEditor::make('vision_description.bn')->label('ভিশনের বিবরণ')->columnSpanFull(),
                ]),
                Tab::make('العربية 🇸🇦')->schema([
                    RichEditor::make('title.ar')->label('العنوان')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->columnSpanFull(),
                    RichEditor::make('description.ar')->label('الوصف')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->columnSpanFull(),
                    TextInput::make('mission_title.ar')->label('عنوان المهمة')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                    RichEditor::make('mission_description.ar')->label('وصف المهمة')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->columnSpanFull(),
                    TextInput::make('vision_title.ar')->label('عنوان الرؤية')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                    RichEditor::make('vision_description.ar')->label('وصف الرؤية')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->columnSpanFull(),
                ]),
            ])->columnSpanFull(),

            Section::make('Main image')->description('The primary About Us photograph.')->schema([
                FileUpload::make('main_image')->disk('public')->directory('about-us/main')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->imagePreviewHeight('220')->helperText('JPEG, PNG or WebP. Maximum 5 MB.')->columnSpanFull(),
            ]),

            Section::make('Publishing & visibility')->columns(2)->schema([
                Toggle::make('is_published')->label('Published')->helperText('Publishing this record will unpublish every other About Us record.')->live(),
                TextInput::make('published_at')->label('Published at')->disabled()->dehydrated(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('title.en')->label('Title')->searchable()->limit(60),
            IconColumn::make('is_published')->label('Published')->boolean(),
            TextColumn::make('published_at')->dateTime()->sortable(),
            TextColumn::make('updated_at')->dateTime()->sortable()->since(),
        ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No About Us record')
            ->emptyStateDescription('Create the permanent About Us record using the Create About Us button.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAboutUs::route('/'),
            'create' => CreateAboutUs::route('/create'),
            'edit' => EditAboutUs::route('/{record}/edit'),
        ];
    }
}
