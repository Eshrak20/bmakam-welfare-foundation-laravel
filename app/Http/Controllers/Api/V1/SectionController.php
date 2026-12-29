<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SectionEntryResource;
use App\Http\Resources\Api\V1\SectionResource;
use App\Models\Section;
use App\Services\Sections\SectionEntryService;
use App\Services\Sections\SectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function __construct(
        private readonly SectionService $sections,
        private readonly SectionEntryService $entries,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'lang' => ['nullable', 'in:en,bn,ar'],
            'search' => ['nullable', 'string', 'max:255'],
            'homepage' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ]);
        $language = $filters['lang'] ?? 'en';
        $paginator = $this->sections->publicSections($filters);

        $items = collect($paginator->items())
            ->map(fn (Section $section) => (new SectionResource($section, $language))->resolve($request))
            ->all();

        return $this->paginated('Sections retrieved successfully', $items, $paginator);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate(['lang' => ['nullable', 'in:en,bn,ar']]);
        $language = $validated['lang'] ?? 'en';
        $section = $this->sections->publicSection($slug);

        return response()->json([
            'success' => true,
            'message' => 'Section retrieved successfully',
            'data' => (new SectionResource($section, $language))->resolve($request),
        ]);
    }

    public function entries(Request $request, string $slug): JsonResponse
    {
        $filters = $request->validate([
            'lang' => ['nullable', 'in:en,bn,ar'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
            'search' => ['nullable', 'string', 'max:255'],
            'media_category_id' => ['nullable', 'integer', 'min:1'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:sort_order,latest,oldest'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);
        $language = $filters['lang'] ?? 'en';
        $section = $this->sections->publicSection($slug);
        $paginator = $this->entries->publicEntries($section, $filters);

        $items = collect($paginator->items())
            ->map(fn ($entry) => (new SectionEntryResource($entry, $language))->resolve($request))
            ->all();

        return $this->paginated('Section entries retrieved successfully', $items, $paginator);
    }

    public function entry(Request $request, string $sectionSlug, string $entrySlug): JsonResponse
    {
        $validated = $request->validate(['lang' => ['nullable', 'in:en,bn,ar']]);
        $language = $validated['lang'] ?? 'en';
        $section = $this->sections->publicSection($sectionSlug);
        $entry = $this->entries->publicEntry($section, $entrySlug);

        return response()->json([
            'success' => true,
            'message' => 'Section entry retrieved successfully',
            'data' => (new SectionEntryResource($entry, $language))->resolve($request),
        ]);
    }

    private function paginated(string $message, array $items, $paginator): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->toArray()['to'] ?? $paginator->lastItem(),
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
