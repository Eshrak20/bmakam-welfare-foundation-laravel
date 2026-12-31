<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DiseaseTypeResource;
use App\Models\DiseaseType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class DiseaseTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $diseaseTypes = DiseaseType::query()
            ->active()
            ->whereHas('patients', fn (Builder $patients) => $patients->whereHas(
                'treatmentCases',
                fn (Builder $cases) => $cases->publiclyVisible()
                    ->where('public_disease_types_approved', true),
            ))
            ->ordered()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Public disease type filters retrieved successfully.',
            'data' => DiseaseTypeResource::collection($diseaseTypes)->resolve(),
        ]);
    }
}
