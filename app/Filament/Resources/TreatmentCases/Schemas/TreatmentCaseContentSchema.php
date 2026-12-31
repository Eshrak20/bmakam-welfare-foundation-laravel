<?php

namespace App\Filament\Resources\TreatmentCases\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

class TreatmentCaseContentSchema
{
    public static function sections(): array
    {
        return [
            Section::make('Case study content')->schema([
                Tabs::make('Treatment information')->tabs([
                    Tab::make('Public description')->schema([
                        RichEditor::make('short_description')->label('Short description')->columnSpanFull(),
                        RichEditor::make('description')->label('Public case-study description')->columnSpanFull(),
                    ]),
                    Tab::make('Diagnosis')->schema([
                        RichEditor::make('diagnosis')->columnSpanFull(),
                    ]),
                    Tab::make('Treatment details')->schema([
                        RichEditor::make('treatment_details')->columnSpanFull(),
                    ]),
                    Tab::make('Treatment plan')->schema([
                        RichEditor::make('treatment_plan')->columnSpanFull(),
                    ]),
                    Tab::make('Procedures performed')->schema([
                        RichEditor::make('procedures_performed')->columnSpanFull(),
                    ]),
                    Tab::make('Treatment outcome')->schema([
                        RichEditor::make('treatment_outcome')->columnSpanFull(),
                    ]),
                    Tab::make('Progress information')->schema([
                        RichEditor::make('progress_information')->columnSpanFull(),
                    ]),
                    Tab::make('Follow-up information')->schema([
                        RichEditor::make('follow_up_information')->columnSpanFull(),
                    ]),
                ])->columnSpanFull(),
            ]),
            Section::make('SEO')->columns(2)->schema([
                RichEditor::make('seo_title')->label('SEO title')->columnSpanFull(),
                RichEditor::make('seo_description')->label('SEO description')->columnSpanFull(),
            ]),
        ];
    }
}
