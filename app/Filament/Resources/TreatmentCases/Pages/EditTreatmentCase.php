<?php

namespace App\Filament\Resources\TreatmentCases\Pages;

use App\Filament\Resources\Pages\ResourceEditRecord;
use App\Filament\Resources\TreatmentCases\TreatmentCaseResource;
use App\Models\TreatmentCase;
use App\Services\TreatmentCases\TreatmentCasePdfService;
use App\Services\TreatmentCases\TreatmentCaseService;
use App\Services\TreatmentCases\TreatmentImageService;
use Dompdf\Dompdf;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EditTreatmentCase extends ResourceEditRecord
{
    protected static string $resource = TreatmentCaseResource::class;

    private array $doctorAssignments = [];

    private array $imageFiles = [];

    private array $imageMetadata = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['doctor_assignments'] = $this->record->doctors
            ->map(fn ($doctor) => ['doctor_id' => $doctor->id, 'role' => $doctor->pivot->role])
            ->all();

        $images = $this->record->images;
        $data['image_files'] = $images->pluck('file_path')->all();
        $firstImage = $images->first();
        $data['image_type'] = $firstImage?->image_type ?? 'other';
        $data['caption'] = $firstImage?->caption;
        $data['image_description'] = $firstImage?->description;
        $data['images_are_active'] = $firstImage?->is_active ?? true;
        $data['images_are_public'] = $firstImage?->is_public ?? false;
        $data['images_are_public_approved'] = $firstImage?->public_approved ?? false;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->doctorAssignments = $data['doctor_assignments'] ?? [];
        unset($data['doctor_assignments']);
        [$this->imageFiles, $this->imageMetadata] = app(TreatmentImageService::class)->extractFormState($data);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $record = parent::handleRecordUpdate($record, $data);
            app(TreatmentCaseService::class)->synchronizeDoctors($record, $this->doctorAssignments);
            app(TreatmentImageService::class)->synchronize($record, $this->imageFiles, $this->imageMetadata);

            return $record;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('approvePublicDiseaseTypes')
                ->label('Approve public disease disclosure')
                ->icon('heroicon-o-eye')
                ->color('warning')
                ->visible(fn (TreatmentCase $record): bool => ! $record->public_disease_types_approved
                    && auth()->user()?->can('approvePublication', $record)
                    && $record->patient?->diseaseTypes()->where('is_active', true)->exists())
                ->requiresConfirmation()
                ->modalDescription('This allows the patient disease types to appear in public treatment-case responses and disease filters.')
                ->action(function (TreatmentCase $record): void {
                    Gate::authorize('approvePublication', $record);
                    $userId = auth()->id();
                    abort_unless($userId !== null, 403);
                    app(TreatmentCaseService::class)->approvePublicDiseaseTypes($record, $userId);
                    Notification::make()->title('Public disease disclosure approved')->success()->send();
                    $this->refreshFormData([
                        'public_disease_types_approved',
                        'public_disease_types_approved_at',
                    ]);
                }),
            Action::make('revokePublicDiseaseTypes')
                ->label('Revoke public disease disclosure')
                ->icon('heroicon-o-eye-slash')
                ->color('danger')
                ->visible(fn (TreatmentCase $record): bool => $record->public_disease_types_approved
                    && auth()->user()?->can('approvePublication', $record))
                ->requiresConfirmation()
                ->action(function (TreatmentCase $record): void {
                    Gate::authorize('approvePublication', $record);
                    app(TreatmentCaseService::class)->revokePublicDiseaseTypesApproval($record);
                    Notification::make()->title('Public disease disclosure revoked')->success()->send();
                    $this->refreshFormData([
                        'public_disease_types_approved',
                        'public_disease_types_approved_at',
                    ]);
                }),
            Action::make('approvePublication')
                ->label('Approve publication')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (TreatmentCase $record): bool => ! $record->publication_approved)
                ->requiresConfirmation()
                ->action(function (TreatmentCase $record): void {
                    app(TreatmentCaseService::class)->approvePublication($record, auth()->id());
                    Notification::make()->title('Publication approved')->success()->send();
                    $this->refreshFormData(['publication_approved', 'publication_approved_at']);
                }),
            Action::make('generatePdf')
                ->label('Generate / regenerate public PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->requiresConfirmation()
                ->visible(fn (TreatmentCase $record): bool => class_exists(Dompdf::class)
                    && $record->isPubliclyVisible())
                ->action(function (TreatmentCase $record): void {
                    app(TreatmentCasePdfService::class)->generate($record);
                    Notification::make()->title('Public case-study PDF generated')->success()->send();
                }),
            Action::make('pdfSetupRequired')
                ->label('PDF generation requires server verification')
                ->icon('heroicon-o-exclamation-triangle')
                ->disabled()
                ->visible(fn (TreatmentCase $record): bool => ! class_exists(Dompdf::class)
                    && $record->isPubliclyVisible()),
            Action::make('downloadPdf')
                ->label('Download generated PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (TreatmentCase $record): bool => $record->isPubliclyVisible()
                    && filled($record->generated_pdf_path)
                    && $record->pdf_outdated_at === null
                    && Storage::disk('local')->exists($record->generated_pdf_path))
                ->url(fn (TreatmentCase $record): string => route('admin.treatment-cases.pdf', ['treatmentCase' => $record->id]))
                ->openUrlInNewTab(),
            DeleteAction::make()->requiresConfirmation(),
            ForceDeleteAction::make()->requiresConfirmation(),
            RestoreAction::make(),
        ];
    }
}
