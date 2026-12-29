<?php

namespace App\Services\Sections;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SectionMediaService
{
    public function deleteAfterCommit(?string $path): void
    {
        if (! filled($path) || str_starts_with($path, 'http')) {
            return;
        }

        DB::afterCommit(function () use ($path): void {
            Storage::disk('public')->delete($path);
        });
    }

    public function replace(?string $oldPath, ?string $newPath): void
    {
        if (filled($oldPath) && $oldPath !== $newPath) {
            $this->deleteAfterCommit($oldPath);
        }
    }
}
