<?php

namespace App\Filament\Resources\Speeches;

use App\Filament\Resources\Speeches\Pages\CreateSpeech;
use App\Filament\Resources\Speeches\Pages\EditSpeech;
use App\Filament\Resources\Speeches\Pages\ListSpeeches;
use App\Models\Speech;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class SpeechResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'sections';
    protected static ?string $model = Speech::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Leadership Speeches';

    protected static string|UnitEnum|null $navigationGroup = 'Site Content';

    protected static ?int $navigationSort = 14;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Speaker information')->description('Identify the speaker and the public leadership position.')->columns(2)->schema([
                Select::make('speaker_type')->label('Speaker type')->options(['chairman' => 'Chairman', 'president' => 'President'])->required()->helperText('Future positions may be added without changing the database schema.'),
                TextInput::make('sort_order')->label('Display order')->numeric()->minValue(0)->default(0)->required(),
            ]),
            Section::make('Speaker photograph')->schema([
                FileUpload::make('speaker_image')->disk('public')->directory('speeches/speakers')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->imagePreviewHeight('220')->helperText('JPEG, PNG or WebP. Maximum 5 MB.')->columnSpanFull(),
            ]),
            Tabs::make('Speaker translations')->tabs([
                Tab::make('English 🇬🇧')->schema([
                    TextInput::make('speaker_name.en')->label('Speaker name (English)')->required(),
                    TextInput::make('designation.en')->label('Designation (English)')->required(),
                    RichEditor::make('title.en')->label('Speech title (English)')->required()->columnSpanFull(),
                    RichEditor::make('description.en')->label('Short description (English)')->required()->columnSpanFull(),
                    RichEditor::make('speech_content.en')->label('Full speech (English)')->required()->columnSpanFull()->minHeight('320px')->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo']),
                ]),
                Tab::make('বাংলা 🇧🇩')->schema([
                    TextInput::make('speaker_name.bn')->label('Speaker name (Bangla)')->placeholder('নাম'),
                    TextInput::make('designation.bn')->label('Designation (Bangla)'),
                    RichEditor::make('title.bn')->label('Speech title (Bangla)')->extraInputAttributes(['lang' => 'bn'])->columnSpanFull(),
                    RichEditor::make('description.bn')->label('Short description (Bangla)')->extraInputAttributes(['lang' => 'bn'])->columnSpanFull(),
                    RichEditor::make('speech_content.bn')->label('Full speech (Bangla)')->extraInputAttributes(['lang' => 'bn'])->columnSpanFull()->minHeight('320px'),
                ]),
                Tab::make('العربية 🇸🇦')->schema([
                    TextInput::make('speaker_name.ar')->label('اسم المتحدث')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                    TextInput::make('designation.ar')->label('الصفة')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                    RichEditor::make('title.ar')->label('عنوان الخطاب')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->columnSpanFull(),
                    RichEditor::make('description.ar')->label('الوصف المختصر')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->columnSpanFull(),
                    RichEditor::make('speech_content.ar')->label('نص الخطاب الكامل')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->columnSpanFull()->minHeight('320px'),
                ]),
            ])->columnSpanFull(),
            Section::make('Publishing & visibility')->columns(2)->schema([
                Toggle::make('is_published')->label('Published')->helperText('A scheduled future publication remains hidden until the date arrives.')->live(),
                TextInput::make('published_at')->label('Publication date')->type('datetime-local')->helperText('Leave blank to publish immediately when enabled.')->dehydrated(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->reorderable('sort_order')->columns([
            ImageColumn::make('speaker_image')->label('Photo')->disk('public')->square(),
            TextColumn::make('speaker_name.en')->label('Speaker')->searchable()->placeholder('Unnamed speaker'),
            TextColumn::make('designation.en')->label('Designation')->searchable(),
            TextColumn::make('speaker_type')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state))->searchable(),
            TextColumn::make('title.en')->label('Title')->limit(50)->searchable(),
            TextColumn::make('sort_order')->sortable(),
            IconColumn::make('is_published')->label('Published')->boolean(),
            TextColumn::make('published_at')->dateTime()->sortable(),
        ])
            ->filters([
                SelectFilter::make('speaker_type')->options(['chairman' => 'Chairman', 'president' => 'President']),
                TernaryFilter::make('is_published')->label('Publication'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->requiresConfirmation(),
                Action::make('publish')->label('Publish')->icon('heroicon-o-check-circle')->visible(fn (Speech $record): bool => ! $record->is_published)->requiresConfirmation()->action(fn (Speech $record) => $record->update(['is_published' => true, 'published_at' => $record->published_at ?? now()])),
                Action::make('unpublish')->label('Unpublish')->icon('heroicon-o-x-circle')->visible(fn (Speech $record): bool => $record->is_published)->requiresConfirmation()->action(fn (Speech $record) => $record->update(['is_published' => false, 'published_at' => null])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No leadership speeches')
            ->emptyStateDescription('Create the first Chairman or President speech.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSpeeches::route('/'),
            'create' => CreateSpeech::route('/create'),
            'edit' => EditSpeech::route('/{record}/edit'),
        ];
    }
}
