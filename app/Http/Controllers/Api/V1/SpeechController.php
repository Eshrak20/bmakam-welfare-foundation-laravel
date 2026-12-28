<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SpeechResource;
use App\Models\Speech;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpeechController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lang' => ['nullable', 'in:en,bn,ar'],
            'speaker_type' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:sort_order,latest,oldest'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ]);
        $language = $validated['lang'] ?? 'en';

        $query = Speech::query()->published();
        if (! empty($validated['speaker_type'])) {
            $query->where('speaker_type', $validated['speaker_type']);
        }
        $sort = $validated['sort'] ?? 'sort_order';
        if ($sort === 'latest') {
            $query->orderByDesc('published_at');
        } elseif ($sort === 'oldest') {
            $query->orderBy('published_at');
        } else {
            $query->orderBy('sort_order')->orderByDesc('published_at');
        }

        $paginator = $query->paginate((int) ($validated['per_page'] ?? 12))->withQueryString();
        $items = collect($paginator->items())->map(fn (Speech $speech) => SpeechResource::make($speech, $language))->all();

        return response()->json([
            'success' => true,
            'message' => 'Speeches retrieved successfully',
            'data' => $items,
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

    public function show(Request $request, Speech $speech): JsonResponse
    {
        if (! $speech->is_published || ($speech->published_at && $speech->published_at->isFuture())) {
            abort(404);
        }
        $language = in_array($request->query('lang'), ['en', 'bn', 'ar'], true)
            ? $request->query('lang')
            : 'en';

        return response()->json([
            'success' => true,
            'message' => 'Speech retrieved successfully',
            'data' => SpeechResource::make($speech, $language),
        ]);
    }
}
