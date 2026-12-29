<?php

namespace App\Filament\Resources\SectionEntries\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

class SectionContentSchema
{
    public static function tabs(): Tabs
    {
        return Tabs::make('Multilingual content')->tabs([
            Tab::make('English')->schema([
                TextInput::make('title_en')->label('English title')->placeholder('e.g. Education for All')->required()->maxLength(255),
                TextInput::make('short_description_en')->label('Short description (English)')->placeholder('Write a brief introduction...')->maxLength(500),
                RichEditor::make('description_en')->label('Full description (English)')
                    ->placeholder('Write the complete section content here...')
                    ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo'])
                    ->columnSpanFull(),
                TextInput::make('seo_title_en')->label('SEO title (English)')->maxLength(255),
                TextInput::make('seo_description_en')->label('SEO description (English)')->maxLength(500),
            ]),
            Tab::make('Bangla')->schema([
                TextInput::make('title_bn')->label('Bangla title')->placeholder('যেমন: সবার জন্য শিক্ষা')->maxLength(255),
                TextInput::make('short_description_bn')->label('Short description (Bangla)')->placeholder('সংক্ষিপ্ত পরিচিতি লিখুন...')->extraInputAttributes(['lang' => 'bn'])->maxLength(500),
                RichEditor::make('description_bn')->label('Full description (Bangla)')
                    ->extraInputAttributes(['lang' => 'bn'])
                    ->toolbarButtons(['bold', 'italic', 'underline', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                    ->columnSpanFull(),
                TextInput::make('seo_title_bn')->label('SEO title (Bangla)')->extraInputAttributes(['lang' => 'bn'])->maxLength(255),
                TextInput::make('seo_description_bn')->label('SEO description (Bangla)')->extraInputAttributes(['lang' => 'bn'])->maxLength(500),
            ]),
            Tab::make('Arabic')->schema([
                TextInput::make('title_ar')->label('Arabic title')->placeholder('مثال: التعليم للجميع')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->maxLength(255),
                TextInput::make('short_description_ar')->label('Short description (Arabic)')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->maxLength(500),
                RichEditor::make('description_ar')->label('Full description (Arabic)')
                    ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])
                    ->toolbarButtons(['bold', 'italic', 'underline', 'h2', 'h3', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                    ->columnSpanFull(),
                TextInput::make('seo_title_ar')->label('SEO title (Arabic)')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->maxLength(255),
                TextInput::make('seo_description_ar')->label('SEO description (Arabic)')->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar'])->maxLength(500),
            ]),
        ]);
    }
}
