<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AboutUsRequest;
use App\Models\AboutUs;
use App\Models\AboutUsImage;
use App\Models\AboutUsStatistic;
use App\Models\AboutUsValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AboutUsAdminController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', AboutUs::class);
        $records = AboutUs::query()->with(['values', 'statistics', 'images'])->latest()->get();

        return response()->json(['success' => true, 'message' => 'About Us records retrieved successfully', 'data' => $records]);
    }

    public function store(AboutUsRequest $request): JsonResponse
    {
        Gate::authorize('create', AboutUs::class);
        $record = DB::transaction(function () use ($request): AboutUs {
            $data = $this->data($request);

            return AboutUs::create($data);
        });

        return response()->json(['success' => true, 'message' => 'About Us created successfully', 'data' => $record->load(['values', 'statistics', 'images'])], 201);
    }

    public function show(AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('view', $aboutUs);

        return response()->json(['success' => true, 'message' => 'About Us retrieved successfully', 'data' => $aboutUs->load(['values', 'statistics', 'images'])]);
    }

    public function update(AboutUsRequest $request, AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        DB::transaction(fn () => $aboutUs->update($this->data($request)));

        return response()->json(['success' => true, 'message' => 'About Us updated successfully', 'data' => $aboutUs->fresh(['values', 'statistics', 'images'])]);
    }

    public function destroy(AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('delete', $aboutUs);
        $aboutUs->delete();

        return response()->json(['success' => true, 'message' => 'About Us deleted successfully', 'data' => null]);
    }

    public function publish(AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('publish', $aboutUs);
        DB::transaction(function () use ($aboutUs): void {
            AboutUs::whereKeyNot($aboutUs->getKey())->where('is_published', true)->update(['is_published' => false, 'published_at' => null]);
            $aboutUs->update(['is_published' => true, 'published_at' => now()]);
        });

        return response()->json(['success' => true, 'message' => 'About Us published successfully', 'data' => $aboutUs->fresh()]);
    }

    public function unpublish(AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('publish', $aboutUs);
        $aboutUs->update(['is_published' => false, 'published_at' => null]);

        return response()->json(['success' => true, 'message' => 'About Us unpublished successfully', 'data' => $aboutUs->fresh()]);
    }

    public function storeValue(Request $request, AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        $data = $request->validate([
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:255'],
            'title.bn' => ['nullable', 'string', 'max:255'],
            'title.ar' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'array'],
            'description.en' => ['required', 'string', 'max:5000'],
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $value = $aboutUs->values()->create($data);

        return response()->json(['success' => true, 'message' => 'Core value created successfully', 'data' => $value], 201);
    }

    public function storeStatistic(Request $request, AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        $data = $request->validate([
            'label' => ['required', 'array'],
            'label.en' => ['required', 'string', 'max:255'],
            'value' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $statistic = $aboutUs->statistics()->create($data);

        return response()->json(['success' => true, 'message' => 'Impact statistic created successfully', 'data' => $statistic], 201);
    }

    public function storeImage(Request $request, AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'alt_text' => ['nullable', 'array'],
            'caption' => ['nullable', 'array'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['image'] = $request->file('image')->store('about-us/gallery', 'public');
        $image = $aboutUs->images()->create($data);

        return response()->json(['success' => true, 'message' => 'Gallery image uploaded successfully', 'data' => $image], 201);
    }

    public function updateValue(Request $request, AboutUs $aboutUs, AboutUsValue $value): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        abort_unless($value->about_us_id === $aboutUs->id, 404);
        $value->update($request->validate([
            'title' => ['sometimes', 'array'],
            'description' => ['sometimes', 'array'],
            'icon' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return response()->json(['success' => true, 'message' => 'Core value updated successfully', 'data' => $value->fresh()]);
    }

    public function destroyValue(AboutUs $aboutUs, AboutUsValue $value): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        abort_unless($value->about_us_id === $aboutUs->id, 404);
        $value->delete();

        return response()->json(['success' => true, 'message' => 'Core value deleted successfully', 'data' => null]);
    }

    public function updateStatistic(Request $request, AboutUs $aboutUs, AboutUsStatistic $statistic): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        abort_unless($statistic->about_us_id === $aboutUs->id, 404);
        $statistic->update($request->validate([
            'label' => ['sometimes', 'array'],
            'value' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return response()->json(['success' => true, 'message' => 'Impact statistic updated successfully', 'data' => $statistic->fresh()]);
    }

    public function destroyStatistic(AboutUs $aboutUs, AboutUsStatistic $statistic): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        abort_unless($statistic->about_us_id === $aboutUs->id, 404);
        $statistic->delete();

        return response()->json(['success' => true, 'message' => 'Impact statistic deleted successfully', 'data' => null]);
    }

    public function updateImage(Request $request, AboutUs $aboutUs, AboutUsImage $image): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        abort_unless($image->about_us_id === $aboutUs->id, 404);
        $data = $request->validate([
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'alt_text' => ['nullable', 'array'],
            'caption' => ['nullable', 'array'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('about-us/gallery', 'public');
        } else {
            unset($data['image']);
        }
        $image->update($data);

        return response()->json(['success' => true, 'message' => 'Gallery image updated successfully', 'data' => $image->fresh()]);
    }

    public function destroyImage(AboutUs $aboutUs, AboutUsImage $image): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        abort_unless($image->about_us_id === $aboutUs->id, 404);
        $image->delete();

        return response()->json(['success' => true, 'message' => 'Gallery image deleted successfully', 'data' => null]);
    }

    private function data(AboutUsRequest $request): array
    {
        $data = $request->validated();
        if ($request->hasFile('main_image')) {
            $data['main_image'] = $request->file('main_image')->store('about-us/main', 'public');
        } else {
            unset($data['main_image']);
        }
        if (isset($data['is_published']) && $data['is_published']) {
            $data['published_at'] ??= now();
        }

        return $data;
    }
}
