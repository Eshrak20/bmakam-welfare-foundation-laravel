<?php

namespace App\Filament\Resources\TreatmentCases\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;

class TreatmentCaseContentSchema
{
    public static function sections(): array
    {
        return [
            Section::make('Case study content')->columns(2)->schema([
                Textarea::make('short_description')->rows(3)->maxLength(1000)->columnSpanFull(),
                RichEditor::make('description')->label('Public case-study description')->columnSpanFull(),
                RichEditor::make('diagnosis')->label('Diagnosis')->columnSpanFull(),
                RichEditor::make('treatment_details')->label('Treatment details')->columnSpanFull(),
                RichEditor::make('treatment_plan')->label('Treatment plan')->columnSpanFull(),
                RichEditor::make('procedures_performed')->label('Procedures performed')->columnSpanFull(),
                RichEditor::make('treatment_outcome')->label('Treatment outcome')->columnSpanFull(),
                RichEditor::make('progress_information')->label('Progress information')->columnSpanFull(),
                RichEditor::make('follow_up_information')->label('Follow-up information')->columnSpanFull(),
            ]),
            Section::make('SEO')->columns(2)->schema([
                TextInput::make('seo_title')->maxLength(255),
                Textarea::make('seo_description')->rows(3)->maxLength(1000),
            ]),
        ];
    }
}
