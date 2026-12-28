<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AboutUsResource;
use App\Models\AboutUs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AboutUsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $language = $this->language($request);
        $data = Cache::remember("public:about-us:{$language}", 300, function () use ($language) {
            $aboutUs = AboutUs::query()
                ->where('is_published', true)
                ->with([
                    'values' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
                    'statistics' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
                    'images' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order'),
                ])
                ->latest('published_at')
                ->first();

            return $aboutUs ? AboutUsResource::make($aboutUs, $language) : null;
        });

        if (! $data) {
            return response()->json([
                'success' => false,
                'message' => 'About Us content is not published.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'About Us retrieved successfully',
            'data' => $data,
        ]);
    }

    private function language(Request $request): string
    {
        return in_array($request->query('lang'), ['en', 'bn', 'ar'], true)
            ? $request->query('lang')
            : 'en';
    }
}
