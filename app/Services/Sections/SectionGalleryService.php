<?php

namespace App\Services\Sections;

use App\Models\SectionEntry;
use App\Models\SectionImage;
use Illuminate\Support\Facades\DB;

class SectionGalleryService
{
    public function __construct(
        private readonly SectionMediaService $media,
    ) {}

    public function delete(SectionImage $image): void
    {
        DB::transaction(function () use ($image): void {
            $path = $image->image;
            $image->delete();
            $this->media->deleteAfterCommit($path);
        });
    }

    public function forceDeleteEntry(SectionEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            $cover = $entry->cover_image;
            $paths = $entry->images()->withTrashed()->pluck('image')->all();
            $entry->images()->withTrashed()->get()->each->forceDelete();
            $entry->forceDelete();
            $this->media->deleteAfterCommit($cover);
            foreach ($paths as $path) {
                $this->media->deleteAfterCommit($path);
            }
        });
    }
}
