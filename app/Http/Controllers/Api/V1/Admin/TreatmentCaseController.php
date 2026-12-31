<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Admin\TreatmentCaseResource;
use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TreatmentCaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', TreatmentCase::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,published,archived'],
            'patient_id' => ['nullable', 'integer', 'min:1'],
            'doctor_id' => ['nullable', 'integer', 'min:1'],
            'disease_type_id' => ['nullable', 'integer', 'min:1', 'exists:disease_types,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $paginator = TreatmentCase::query()
            ->with(['patient:id,patient_code,full_name,phone', 'patient.diseaseTypes', 'doctors:id,doctor_code,full_name'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['patient_id'] ?? null, fn ($query, $patient) => $query->where('patient_id', $patient))
            ->when($filters['doctor_id'] ?? null, fn ($query, $doctor) => $query->whereHas('doctors', fn ($q) => $q->whereKey($doctor)))
            ->when($filters['disease_type_id'] ?? null, fn ($query, $diseaseType) => $query->whereHas(
                'patient.diseaseTypes',
                fn ($diseaseTypes) => $diseaseTypes->whereKey($diseaseType),
            ))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('case_code', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->orderBy('sort_order')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Treatment cases retrieved successfully.',
            'data' => TreatmentCaseResource::collection($paginator->items())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(int $treatmentCase): JsonResponse
    {
        $record = TreatmentCase::query()->with([
            'patient.diseaseTypes', 'doctors', 'images', 'documents',
        ])->findOrFail($treatmentCase);
        Gate::authorize('view', $record);

        return response()->json([
            'success' => true,
            'message' => 'Treatment case retrieved successfully.',
            'data' => (new TreatmentCaseResource($record))->resolve(),
        ]);
    }

    public function downloadDocument(int $document)
    {
        $record = TreatmentDocument::query()->findOrFail($document);
        Gate::authorize('downloadPrivateDocument', $record);
        abort_if(str_starts_with($record->file_path, '/') || in_array('..', explode('/', $record->file_path), true), 404);
        abort_unless(Storage::disk('local')->exists($record->file_path), 404);
        app(AuditLogService::class)->record('treatment_document.private_downloaded', $record);

        return Storage::disk('local')->download($record->file_path, basename($record->original_filename), [
            'Content-Type' => $record->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadPdf(int $treatmentCase)
    {
        $record = TreatmentCase::query()->findOrFail($treatmentCase);
        Gate::authorize('view', $record);
        abort_unless(filled($record->generated_pdf_path) && Storage::disk('local')->exists($record->generated_pdf_path), 404);
        abort_if(str_starts_with($record->generated_pdf_path, '/') || in_array('..', explode('/', $record->generated_pdf_path), true), 404);

        return Storage::disk('local')->download($record->generated_pdf_path, $record->case_code.'-case-study.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
