<?php

namespace App\Filament\Resources\FooterContents;

use App\Filament\Resources\FooterContents\Pages\CreateFooterContent;
use App\Filament\Resources\FooterContents\Pages\EditFooterContent;
use App\Filament\Resources\FooterContents\Pages\ListFooterContents;
use App\Models\FooterContent;
use Filament\Forms\Components\RichEditor;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Filament\Resources\Concerns\RequiresResourcePermission;

class FooterContentResource extends Resource
{
    use RequiresResourcePermission;
    protected static ?string $permissionResource = 'sections';
    protected static ?string $model = FooterContent::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Footer content';

    protected static string|\UnitEnum|null $navigationGroup = 'Site Content';

    protected static ?int $navigationSort = 12;

    public static function canCreate(): bool
    {
        return static::getAuthorizationResponse('create')->allowed()
            && !FooterContent::query()->exists();
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Long description')
                ->description('The main descriptive text shown in the website footer.')
                ->schema([
                    RichEditor::make('long_description_en')
                        ->label('Long Description (English)')
                        ->placeholder('Write the English foundation description...')
                        ->helperText('Use concise paragraphs and optional lists.')
                        ->minHeight('280px')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])

                        ->columnSpanFull(),
                    RichEditor::make('long_description_bn')
                        ->label('Long Description (বাংলা)')
                        ->placeholder('ওয়েবসাইট ফুটারের জন্য বাংলা বর্ণনা লিখুন...')
                        ->helperText('বাংলা ভাষায় বর্ণনার পূর্ণ তথ্য লিখুন।')
                        ->minHeight('280px')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])

                        ->columnSpanFull(),
                    RichEditor::make('long_description_ar')
                        ->label('Long Description (العربية)')
                        ->placeholder('اكتب الوصف العربي الكامل للتذييل...')
                        ->helperText('يساند محرر اللغة العربية اتجاه الكتابة من اليمين إلى اليسار.')
                        ->minHeight('280px')
                        ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])

                        ->columnSpanFull(),
                ]),

            Section::make('Highlighted description')
                ->description('A prominent short description or callout shown in the footer.')
                ->schema([
                    RichEditor::make('highlighted_description_en')
                        ->label('Highlighted Description (English)')
                        ->placeholder('Write the highlighted English text...')
                        ->helperText('Keep this text short and visually meaningful.')
                        ->minHeight('220px')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                        ->columnSpanFull(),
                    RichEditor::make('highlighted_description_bn')
                        ->label('Highlighted Description (বাংলা)')
                        ->placeholder('গুরুত্বপূর্ণ বাংলা বার্তা লিখুন...')
                        ->helperText('এই লেখা সংক্ষিপ্ত এবং দৃষ্টিনন্দন রাখুন।')
                        ->minHeight('220px')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                        ->columnSpanFull(),
                    RichEditor::make('highlighted_description_ar')
                        ->label('Highlighted Description (العربية)')
                        ->placeholder('اكتب النص العربي المميز...')
                        ->helperText('استخدم نصًا قصيرًا وواضحًا للعرض البارز.')
                        ->minHeight('220px')
                        ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                        ->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('long_description_en')
                    ->label('English summary')
                    ->html()
                    ->limit(70)
                    ->placeholder('Not configured'),
                TextColumn::make('updated_at')
                    ->label('Last updated')
                    ->dateTime('M j, Y g:i A')
                    ->sortable()
                    ->since(),
            ])
            ->emptyStateHeading('Footer content not configured')
            ->emptyStateDescription('Create the single footer content record to begin managing multilingual footer information.')
            ->emptyStateIcon('heroicon-o-document-text');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFooterContents::route('/'),
            'create' => CreateFooterContent::route('/create'),
            'edit' => EditFooterContent::route('/{record}/edit'),
        ];
    }
}
