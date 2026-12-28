<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SpeechRequest;
use App\Models\Speech;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SpeechAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Speech::class);
        $query = Speech::query();
        if ($request->filled('speaker_type')) {
            $query->where('speaker_type', $request->string('speaker_type'));
        }
        $records = $query->orderBy('sort_order')->orderByDesc('created_at')->paginate(
            (int) $request->integer('per_page', 20)
        );

        return response()->json([
            'success' => true,
            'message' => 'Speeches retrieved successfully',
            'data' => $records->items(),
            'meta' => ['current_page' => $records->currentPage(), 'last_page' => $records->lastPage(), 'per_page' => $records->perPage(), 'total' => $records->total()],
        ]);
    }

    public function store(SpeechRequest $request): JsonResponse
    {
        Gate::authorize('create', Speech::class);
        $record = Speech::create($this->data($request));

        return response()->json(['success' => true, 'message' => 'Speech created successfully', 'data' => $record], 201);
    }

    public function show(Speech $speech): JsonResponse
    {
        Gate::authorize('view', $speech);

        return response()->json(['success' => true, 'message' => 'Speech retrieved successfully', 'data' => $speech]);
    }

    public function update(SpeechRequest $request, Speech $speech): JsonResponse
    {
        Gate::authorize('update', $speech);
        DB::transaction(fn () => $speech->update($this->data($request)));

        return response()->json(['success' => true, 'message' => 'Speech updated successfully', 'data' => $speech->fresh()]);
    }

    public function destroy(Speech $speech): JsonResponse
    {
        Gate::authorize('delete', $speech);
        $speech->delete();

        return response()->json(['success' => true, 'message' => 'Speech deleted successfully', 'data' => null]);
    }

    public function publish(Speech $speech): JsonResponse
    {
        Gate::authorize('publish', $speech);
        $speech->update(['is_published' => true, 'published_at' => $speech->published_at ?? now()]);

        return response()->json(['success' => true, 'message' => 'Speech published successfully', 'data' => $speech->fresh()]);
    }

    public function unpublish(Speech $speech): JsonResponse
    {
        Gate::authorize('publish', $speech);
        $speech->update(['is_published' => false, 'published_at' => null]);

        return response()->json(['success' => true, 'message' => 'Speech unpublished successfully', 'data' => $speech->fresh()]);
    }

    public function reorder(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Speech::class);
        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer', 'exists:speeches,id'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);
        DB::transaction(function () use ($validated): void {
            foreach ($validated['items'] as $item) {
                Speech::whereKey($item['id'])->update(['sort_order' => $item['sort_order']]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Speeches reordered successfully', 'data' => null]);
    }

    private function data(SpeechRequest $request): array
    {
        $data = $request->validated();
        if ($request->hasFile('speaker_image')) {
            $data['speaker_image'] = $request->file('speaker_image')->store('speeches/speakers', 'public');
        } else {
            unset($data['speaker_image']);
        }
        if (isset($data['is_published']) && $data['is_published']) {
            $data['published_at'] ??= now();
        }

        return $data;
    }
}
