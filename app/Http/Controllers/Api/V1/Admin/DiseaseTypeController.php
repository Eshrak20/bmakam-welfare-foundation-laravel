<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DiseaseTypeResource;
use App\Models\DiseaseType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DiseaseTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', DiseaseType::class);
        $filters = $request->validate([
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $diseaseTypes = DiseaseType::query()
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->active())
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->ordered()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Disease types retrieved successfully.',
            'data' => DiseaseTypeResource::collection($diseaseTypes)->resolve(),
        ]);
    }
}
