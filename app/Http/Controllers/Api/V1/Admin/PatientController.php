<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientWriteRequest;
use App\Http\Resources\Api\V1\Admin\PatientResource;
use App\Models\Patient;
use App\Models\User;
use App\Services\PatientDiseaseTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PatientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Patient::class);
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $paginator = Patient::query()
            ->accessibleBy($user)
            ->with('diseaseTypes')
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('patient_code', 'like', "%{$search}%")
                ->orWhere('full_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->orderBy('full_name')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Patients retrieved successfully.',
            'data' => PatientResource::collection($paginator->items())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(int $patient): JsonResponse
    {
        $record = Patient::query()->with(['diseaseTypes', 'treatmentCases' => fn ($query) => $query
            ->select(['id', 'patient_id', 'case_code', 'title', 'slug', 'status', 'treatment_start_date', 'publication_approved'])
            ->with('doctors:id,doctor_code,full_name')])->findOrFail($patient);
        Gate::authorize('view', $record);

        return response()->json([
            'success' => true,
            'message' => 'Patient retrieved successfully.',
            'data' => (new PatientResource($record))->resolve(),
        ]);
    }

    public function store(PatientWriteRequest $request): JsonResponse
    {
        Gate::authorize('create', Patient::class);
        $data = $request->validated();
        $diseaseTypeIds = $data['disease_type_ids'] ?? [];
        unset($data['disease_type_ids']);

        $patient = DB::transaction(function () use ($data, $diseaseTypeIds): Patient {
            $patient = Patient::query()->create($data);
            app(PatientDiseaseTypeService::class)->sync($patient, $diseaseTypeIds);

            return $patient->load('diseaseTypes');
        });

        return response()->json([
            'success' => true,
            'message' => 'Patient created successfully.',
            'data' => (new PatientResource($patient))->resolve($request),
        ], 201);
    }

    public function update(PatientWriteRequest $request, int $patient): JsonResponse
    {
        $record = Patient::query()->findOrFail($patient);
        Gate::authorize('update', $record);
        $data = $request->validated();
        $hasDiseaseTypeIds = \array_key_exists('disease_type_ids', $data);
        $diseaseTypeIds = $data['disease_type_ids'] ?? [];
        unset($data['disease_type_ids']);

        $record = DB::transaction(function () use ($record, $data, $hasDiseaseTypeIds, $diseaseTypeIds): Patient {
            $record->fill($data)->save();

            if ($hasDiseaseTypeIds) {
                app(PatientDiseaseTypeService::class)->sync($record, $diseaseTypeIds);
            }

            return $record->load('diseaseTypes');
        });

        return response()->json([
            'success' => true,
            'message' => 'Patient updated successfully.',
            'data' => (new PatientResource($record))->resolve($request),
        ]);
    }

    public function treatmentCases(int $patient): JsonResponse
    {
        $record = Patient::query()->findOrFail($patient);
        Gate::authorize('view', $record);
        $cases = $record->treatmentCases()->with('doctors:id,doctor_code,full_name')
            ->orderByDesc('treatment_start_date')->get();

        return response()->json([
            'success' => true,
            'message' => 'Patient treatment history retrieved successfully.',
            'data' => $cases->map(fn ($case) => [
                'case_id' => $case->case_code,
                'title' => $case->title,
                'slug' => $case->slug,
                'treatment_start_date' => $case->treatment_start_date?->toDateString(),
                'status' => $case->status->value,
                'publication_approved' => $case->publication_approved,
                'doctors' => $case->doctors->map(fn ($doctor) => [
                    'doctor_id' => $doctor->doctor_code,
                    'name' => $doctor->full_name,
                    'role' => $doctor->pivot->role,
                ]),
            ]),
        ]);
    }
}
