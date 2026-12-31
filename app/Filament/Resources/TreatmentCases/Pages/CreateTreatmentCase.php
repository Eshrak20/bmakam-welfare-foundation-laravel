<?php

namespace App\Filament\Resources\TreatmentCases\Pages;

use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Filament\Resources\TreatmentCases\TreatmentCaseResource;
use App\Models\TreatmentCase;
use App\Services\TreatmentCases\TreatmentCaseService;
use App\Services\TreatmentCases\TreatmentImageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateTreatmentCase extends ResourceCreateRecord
{
    protected static string $resource = TreatmentCaseResource::class;

    private array $doctorAssignments = [];

    private array $imageFiles = [];

    private array $imageMetadata = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->doctorAssignments = $data['doctor_assignments'] ?? [];
        unset($data['doctor_assignments']);
        [$this->imageFiles, $this->imageMetadata] = app(TreatmentImageService::class)->extractFormState($data);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var TreatmentCase $case */
            $case = parent::handleRecordCreation($data);
            app(TreatmentCaseService::class)->synchronizeDoctors($case, $this->doctorAssignments);
            app(TreatmentImageService::class)->synchronize($case, $this->imageFiles, $this->imageMetadata);

            return $case;
        });
    }
}
