<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MediaController extends Controller
{
    public function __construct(
        protected MediaService $mediaService
    ) {}

    /**
     * GET /media/categories
     */
    public function categories(): JsonResponse
    {
        $categories = $this->mediaService->categories();

        return $this->success(
            'Media categories retrieved successfully.',
            $categories
        );
    }

    /**
     * GET /media/categories/{slug}
     */
    public function category(string $slug): JsonResponse
    {
        $category = $this->mediaService->category($slug);

        return $this->success(
            'Media category retrieved successfully.',
            $category
        );
    }

    /**
     * GET /media/albums
     */
    public function albums(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:latest,oldest,title_asc,title_desc,featured,sort_order'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
            'featured' => ['nullable', 'boolean'],
        ]);

        $albums = $this->mediaService->albums($filters);

        return $this->paginated(
            'Media albums retrieved successfully.',
            $albums
        );
    }

    /**
     * GET /media/albums/{slug}
     */
    public function album(string $slug): JsonResponse
    {
        $album = $this->mediaService->album($slug);

        return $this->success(
            'Media album retrieved successfully.',
            $album
        );
    }

    /**
     * GET /media/albums/{slug}/images
     */
    public function albumImages(
        Request $request,
        string $slug
    ): JsonResponse {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $images = $this->mediaService->albumImages(
            $slug,
            (int) ($validated['per_page'] ?? 24)
        );

        return $this->paginated(
            'Album images retrieved successfully.',
            $images
        );
    }

    /**
     * GET /media/videos
     */
    public function videos(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:latest,oldest,title_asc,title_desc,featured,sort_order'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
            'featured' => ['nullable', 'boolean'],
        ]);

        $videos = $this->mediaService->videos($filters);

        return $this->paginated(
            'Media videos retrieved successfully.',
            $videos
        );
    }

    /**
     * GET /media/videos/{slug}
     */
    public function video(string $slug): JsonResponse
    {
        $video = $this->mediaService->video($slug);

        return $this->success(
            'Media video retrieved successfully.',
            $video
        );
    }

    /**
     * Standard success response.
     */
    protected function success(
        string $message,
        mixed $data,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'code' => $status,
            'data' => $data,
        ], $status);
    }

    /**
     * Standard pagination response.
     */
    protected function paginated(
        string $message,
        $paginator
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'code' => 200,
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'has_more_pages' => $paginator->hasMorePages(),
            ],
                'links' => [
                    'first' => $paginator->url(1),
                    'last' => $paginator->url($paginator->lastPage()),
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
        ]);
    }
}
