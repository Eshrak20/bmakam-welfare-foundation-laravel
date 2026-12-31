<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Public\DoctorResource;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DoctorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
            'search' => ['nullable', 'string', 'max:255'],
            'specialty' => ['nullable', 'string', 'max:255'],
        ]);

        $paginator = Doctor::query()
            ->active()
            ->where('public_profile_approved', true)
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search): void {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('specialty', 'like', "%{$search}%")
                    ->orWhere('qualifications', 'like', "%{$search}%");
            }))
            ->when($filters['specialty'] ?? null, fn ($query, $specialty) => $query->where('specialty', 'like', "%{$specialty}%"))
            ->orderBy('full_name')
            ->paginate((int) ($filters['per_page'] ?? 12))
            ->withQueryString();

        $data = collect($paginator->items())
            ->map(fn (Doctor $doctor) => (new DoctorResource($doctor))->resolve($request))
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Doctors retrieved successfully.',
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'has_more_pages' => $paginator->hasMorePages(),
            ],
        ]);
    }

    public function show(Request $request, string $doctorCode): JsonResponse
    {
        $doctor = Doctor::query()
            ->active()
            ->where('public_profile_approved', true)
            ->where('doctor_code', $doctorCode)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Doctor retrieved successfully.',
            'data' => (new DoctorResource($doctor))->resolve($request),
        ]);
    }

    public function image(string $doctorCode)
    {
        $doctor = Doctor::query()
            ->active()
            ->where('public_profile_approved', true)
            ->whereNotNull('profile_image_path')
            ->where('doctor_code', $doctorCode)
            ->firstOrFail();
        abort_if(str_starts_with($doctor->profile_image_path, '/') || in_array('..', explode('/', $doctor->profile_image_path), true), 404);
        abort_unless(Storage::disk('local')->exists($doctor->profile_image_path), 404);

        return response()->file(Storage::disk('local')->path($doctor->profile_image_path), [
            'Content-Type' => Storage::disk('local')->mimeType($doctor->profile_image_path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
