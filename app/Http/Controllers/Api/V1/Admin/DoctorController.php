<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Admin\DoctorResource;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DoctorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Doctor::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'specialty' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $paginator = Doctor::query()
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($filters['specialty'] ?? null, fn ($query, $value) => $query->where('specialty', 'like', "%{$value}%"))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('doctor_code', 'like', "%{$search}%")
                ->orWhere('full_name', 'like', "%{$search}%")
                ->orWhere('specialty', 'like', "%{$search}%")
                ->orWhere('qualifications', 'like', "%{$search}%")))
            ->orderBy('full_name')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Doctors retrieved successfully.',
            'data' => DoctorResource::collection($paginator->items())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(int $doctor): JsonResponse
    {
        $record = Doctor::query()->with([
            'treatmentCases:id,case_code,title,slug,status,patient_id,treatment_start_date',
            'treatmentCases.patient:id,patient_code,full_name',
        ])
            ->findOrFail($doctor);
        Gate::authorize('view', $record);

        return response()->json([
            'success' => true,
            'message' => 'Doctor retrieved successfully.',
            'data' => (new DoctorResource($record))->resolve(),
        ]);
    }

    public function patients(int $doctor): JsonResponse
    {
        $record = Doctor::query()->findOrFail($doctor);
        Gate::authorize('view', $record);
        $patients = $record->patients()->withCount('treatmentCases')->orderBy('full_name')->get();

        return response()->json([
            'success' => true,
            'message' => 'Doctor patients retrieved successfully.',
            'data' => $patients->map(fn ($patient) => [
                'patient_id' => $patient->patient_code,
                'full_name' => $patient->full_name,
                'is_active' => $patient->is_active,
                'treatment_cases_count' => $patient->treatment_cases_count,
            ]),
        ]);
    }

    public function treatmentCases(int $doctor): JsonResponse
    {
        $record = Doctor::query()->with(['treatmentCases' => fn ($query) => $query
            ->with(['patient:id,patient_code,full_name', 'doctors:id,doctor_code,full_name'])
            ->orderByDesc('treatment_start_date')])->findOrFail($doctor);
        Gate::authorize('view', $record);

        return response()->json([
            'success' => true,
            'message' => 'Doctor treatment history retrieved successfully.',
            'data' => $record->treatmentCases->map(fn ($case) => [
                'case_id' => $case->case_code,
                'title' => $case->title,
                'slug' => $case->slug,
                'treatment_start_date' => $case->treatment_start_date?->toDateString(),
                'status' => $case->status->value,
                'patient' => [
                    'patient_id' => $case->patient->patient_code,
                    'full_name' => $case->patient->full_name,
                ],
                'doctors' => $case->doctors->map(fn ($otherDoctor) => [
                    'doctor_id' => $otherDoctor->doctor_code,
                    'name' => $otherDoctor->full_name,
                    'role' => $otherDoctor->pivot->role,
                ]),
            ]),
        ]);
    }
}
