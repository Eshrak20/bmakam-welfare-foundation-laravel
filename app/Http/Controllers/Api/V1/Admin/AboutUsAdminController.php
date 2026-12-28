<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AboutUsRequest;
use App\Models\AboutUs;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AboutUsAdminController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', AboutUs::class);
        $records = AboutUs::query()->latest()->get();

        return response()->json(['success' => true, 'message' => 'About Us records retrieved successfully', 'data' => $records]);
    }

    public function store(AboutUsRequest $request): JsonResponse
    {
        Gate::authorize('create', AboutUs::class);
        $record = DB::transaction(function () use ($request): AboutUs {
            $data = $this->data($request);

            return AboutUs::create($data);
        });

        return response()->json(['success' => true, 'message' => 'About Us created successfully', 'data' => $record], 201);
    }

    public function show(AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('view', $aboutUs);

        return response()->json(['success' => true, 'message' => 'About Us retrieved successfully', 'data' => $aboutUs]);
    }

    public function update(AboutUsRequest $request, AboutUs $aboutUs): JsonResponse
    {
        Gate::authorize('update', $aboutUs);
        DB::transaction(fn () => $aboutUs->update($this->data($request)));

        return response()->json(['success' => true, 'message' => 'About Us updated successfully', 'data' => $aboutUs->fresh()]);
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
