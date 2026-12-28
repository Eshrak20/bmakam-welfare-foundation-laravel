<?php

namespace App\Services;

use App\Models\MediaAlbum;
use App\Models\MediaAlbumImage;
use App\Models\MediaCategory;
use App\Models\MediaVideo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    public function extractYouTubeId(string $url): ?string
    {
        $url = trim($url);

        if (! preg_match('/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be|m\.youtube\.com)\//i', $url)) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = trim($parts['path'] ?? '', '/');

        if (in_array($host, ['youtu.be'], true) && filled($path)) {
            $id = explode('/', $path)[0];
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? null;

            if (! $id && preg_match('#^/(?:shorts|embed)/([^/?]+)#', '/'.$path, $matches)) {
                $id = $matches[1];
            }
        } else {
            return null;
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
    }

    public function generateImageThumbnail(string $originalPath, ?string $targetPath = null): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($originalPath)) {
            return null;
        }

        $sourcePath = $disk->path($originalPath);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($sourcePath);
        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default => null,
        };

        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width < 1 || $height < 1) {
            imagedestroy($source);

            return null;
        }

        $targetWidth = min(480, $width);
        $targetHeight = (int) round($height * ($targetWidth / $width));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if (in_array($mime, ['image/png', 'image/webp'], true)) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
        }

        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $encoded = imagejpeg($target, null, 82);
        $contents = ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        if (! $encoded || ! is_string($contents)) {
            throw new \RuntimeException('Unable to encode the album image thumbnail.');
        }

        $path = $targetPath ?: 'media/albums/thumbnails/'.Str::uuid().'.jpg';
        $disk->makeDirectory(dirname($path));

        if (! $disk->put($path, $contents)) {
            throw new \RuntimeException("Unable to save the album image thumbnail: {$path}");
        }

        return $path;
    }

    public function organizeCategoryImage(MediaCategory $category): void
    {
        if (! filled($category->image) || str_starts_with($category->image, 'http')) {
            return;
        }

        $target = 'media/categories/'.$category->slug.'/'.$category->slug.'-cover.'.$this->extensionFor($category->image);
        $organized = $this->movePublicFile($category->image, $target, $category);

        if ($organized !== $category->image && ! $category->updateQuietly(['image' => $organized])) {
            throw new \RuntimeException("Unable to save the organized category image path for category {$category->getKey()}.");
        }
    }

    public function organizeAlbumMedia(MediaAlbum $album): void
    {
        $category = $album->category()->withTrashed()->firstOrFail();
        $directory = 'media/'.$category->slug.'/albums/'.$album->slug;
        $originalCover = $album->cover_image;
        $images = $album->images()->orderBy('sort_order')->orderBy('id')->get();
        $plans = [];
        $sourcePaths = $images->pluck('image')->all();
        $sourceThumbnailPaths = $images->pluck('thumbnail')->filter()->all();

        if (count($sourcePaths) !== count(array_unique($sourcePaths))) {
            throw new \RuntimeException("Album {$album->getKey()} has duplicate photograph file paths.");
        }

        $sharedImagePaths = $this->mediaPathsReferencedOutsideAlbumImages($sourcePaths, $images->modelKeys());

        foreach ($images as $index => $image) {
            $extension = $this->extensionFor($image->image);
            $filename = $album->slug.'-media-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT).'.'.$extension;
            $target = "{$directory}/photos/{$filename}";

            if (
                $image->image !== $target
                && Storage::disk('public')->exists($target)
                && (! in_array($target, $sourcePaths, true) || in_array($target, $sharedImagePaths, true))
            ) {
                $target = $this->availablePath($target);
            }

            $plans[] = [
                'record' => $image,
                'source' => $image->image,
                'target' => $target,
                'thumbnail' => $image->thumbnail,
                'original_image' => $image->image,
                'original_thumbnail' => $image->thumbnail,
                'preserve_source' => in_array($image->image, $sharedImagePaths, true),
                'temporary' => null,
            ];
        }

        $disk = Storage::disk('public');
        if ($plans !== []) {
            $disk->makeDirectory("{$directory}/photos");
        }

        foreach ($plans as &$plan) {
            if ($plan['source'] === $plan['target']) {
                continue;
            }

            $temporary = "{$directory}/photos/.reorder-".Str::uuid().'.'.$this->extensionFor($plan['source']);
            $staged = $plan['preserve_source']
                ? $disk->copy($plan['source'], $temporary)
                : $disk->move($plan['source'], $temporary);

            if (! $staged) {
                throw new \RuntimeException("Unable to stage album photograph: {$plan['source']}");
            }

            $plan['temporary'] = $temporary;
        }
        unset($plan);

        foreach ($plans as &$plan) {
            if ($plan['temporary'] === null) {
                continue;
            }

            if (! $disk->move($plan['temporary'], $plan['target'])) {
                throw new \RuntimeException("Unable to organize album photograph: {$plan['target']}");
            }
        }
        unset($plan);

        $newImagePaths = [];
        $newThumbnailPaths = [];

        foreach ($plans as $plan) {
            /** @var MediaAlbumImage $image */
            $image = $plan['record'];
            $thumbnailPath = null;
            $thumbnailTarget = "{$directory}/thumbnails/".pathinfo($plan['target'], PATHINFO_FILENAME).'-thumb.jpg';

            if (
                Storage::disk('public')->exists($thumbnailTarget)
                && ! in_array($thumbnailTarget, $sourceThumbnailPaths, true)
            ) {
                $thumbnailTarget = $this->availablePath($thumbnailTarget);
            }

            $generatedThumbnail = $this->generateImageThumbnail($plan['target'], $thumbnailTarget);

            if ($generatedThumbnail) {
                $thumbnailPath = $generatedThumbnail;
            } elseif (filled($plan['thumbnail']) && Storage::disk('public')->exists($plan['thumbnail'])) {
                $thumbnailPath = $plan['thumbnail'];
            }

            $changes = [];
            if ($image->image !== $plan['target']) {
                $changes['image'] = $plan['target'];
            }
            if ($image->thumbnail !== $thumbnailPath) {
                $changes['thumbnail'] = $thumbnailPath;
            }

            if ($changes && ! $image->updateQuietly($changes)) {
                throw new \RuntimeException("Unable to save organized paths for album photograph {$image->getKey()}.");
            }

            $newImagePaths[] = $plan['target'];
            if (filled($thumbnailPath)) {
                $newThumbnailPaths[] = $thumbnailPath;
            }
        }

        $coverUsesAlbumPhoto = filled($originalCover) && in_array($originalCover, $sourcePaths, true);

        if ($coverUsesAlbumPhoto) {
            $album->updateQuietly(['cover_image' => null]);
        }

        $oldPaths = collect($plans)
            ->flatMap(fn (array $plan): array => array_filter([$plan['original_image'], $plan['original_thumbnail']]))
            ->unique()
            ->all();
        $this->deleteFilesAndEmptyDirectories(array_values(array_diff($oldPaths, [...$newImagePaths, ...$newThumbnailPaths])));

        if (! $coverUsesAlbumPhoto && filled($album->cover_image) && ! str_starts_with($album->cover_image, 'http')) {
            $coverTarget = "{$directory}/cover/{$album->slug}-cover.".$this->extensionFor($album->cover_image);
            $organizedCover = $this->movePublicFile($album->cover_image, $coverTarget, $album);

            if ($organizedCover !== $album->cover_image && ! $album->updateQuietly(['cover_image' => $organizedCover])) {
                throw new \RuntimeException("Unable to save the organized cover path for album {$album->getKey()}.");
            }
        }
    }

    public function organizeVideoFiles(MediaVideo $video): void
    {
        if ($video->video_type !== 'uploaded') {
            return;
        }

        $category = $video->category()->withTrashed()->firstOrFail();
        $directory = 'media/'.$category->slug.'/videos/'.$video->slug;
        $changes = [];

        if (filled($video->video_path)) {
            $target = "{$directory}/{$video->slug}-video.".$this->extensionFor($video->video_path);
            $organized = $this->movePublicFile($video->video_path, $target, $video);
            if ($organized !== $video->video_path) {
                $changes['video_path'] = $organized;
            }
        }

        if (filled($video->thumbnail) && ! str_starts_with($video->thumbnail, 'http')) {
            $target = "{$directory}/{$video->slug}-thumbnail.".$this->extensionFor($video->thumbnail);
            $organized = $this->movePublicFile($video->thumbnail, $target, $video);
            if ($organized !== $video->thumbnail) {
                $changes['thumbnail'] = $organized;
            }
        }

        if ($changes && ! $video->updateQuietly($changes)) {
            throw new \RuntimeException("Unable to save organized file paths for video {$video->getKey()}.");
        }
    }

    public function deleteFilesAndEmptyDirectories(array $paths, ?Model $except = null): void
    {
        $disk = Storage::disk('public');
        $paths = array_values(array_unique(array_filter($paths, 'is_string')));
        $candidates = [];

        foreach ($paths as $path) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                continue;
            }

            if (str_starts_with($path, '/') || in_array('..', explode('/', $path), true)) {
                throw new \InvalidArgumentException('Media paths must be relative paths inside the public disk.');
            }

            $candidates[] = $path;
        }

        $referencedPaths = $this->referencedMediaPaths($candidates, $except);

        foreach ($candidates as $path) {
            if (in_array($path, $referencedPaths, true)) {
                continue;
            }

            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new \RuntimeException("Unable to remove media file: {$path}");
            }

            $this->removeEmptyMediaDirectories(dirname($path));
        }
    }

    private function movePublicFile(string $source, string $target, ?Model $except = null): string
    {
        $disk = Storage::disk('public');

        if ($source === $target) {
            return $source;
        }
        if (! $disk->exists($source)) {
            throw new \RuntimeException("Media file does not exist on the public disk: {$source}");
        }

        $disk->makeDirectory(dirname($target));
        if ($disk->exists($target)) {
            $target = $this->availablePath($target);
        }

        $shared = $this->referencedMediaPaths([$source], $except) !== [];
        $moved = $shared ? $disk->copy($source, $target) : $disk->move($source, $target);

        if (! $moved) {
            throw new \RuntimeException("Unable to move media file from {$source} to {$target}");
        }

        if (! $shared) {
            $this->removeEmptyMediaDirectories(dirname($source));
        }

        return $target;
    }

    private function mediaPathsReferencedOutsideAlbumImages(array $paths, array $imageIds): array
    {
        if ($paths === []) {
            return [];
        }

        $references = MediaCategory::withTrashed()
            ->whereIn('image', $paths)
            ->pluck('image')
            ->all();
        $references = [
            ...$references,
            ...MediaAlbum::withTrashed()
                ->whereIn('cover_image', $paths)
                ->pluck('cover_image')
                ->all(),
            ...MediaAlbumImage::withTrashed()
                ->where(fn ($query) => $query->whereIn('image', $paths)->orWhereIn('thumbnail', $paths))
                ->when($imageIds, fn ($query) => $query->whereNotIn('id', $imageIds))
                ->get(['image', 'thumbnail'])
                ->flatMap(fn (MediaAlbumImage $image): array => [$image->image, $image->thumbnail])
                ->all(),
            ...MediaVideo::withTrashed()
                ->where(fn ($query) => $query->whereIn('video_path', $paths)->orWhereIn('thumbnail', $paths))
                ->get(['video_path', 'thumbnail'])
                ->flatMap(fn (MediaVideo $video): array => [$video->video_path, $video->thumbnail])
                ->all(),
        ];

        return array_values(array_unique(array_filter($references)));
    }

    private function availablePath(string $path): string
    {
        $directory = dirname($path);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = pathinfo($path, PATHINFO_FILENAME);
        $candidate = $path;
        $suffix = 2;
        $disk = Storage::disk('public');

        while ($disk->exists($candidate)) {
            $candidate = "{$directory}/{$filename}-{$suffix}.{$extension}";
            $suffix++;
        }

        return $candidate;
    }

    private function extensionFor(string $path): string
    {
        $mime = Storage::disk('public')->mimeType($path);
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            default => null,
        };

        if (! $extension) {
            throw new \RuntimeException("Unsupported or unverifiable media content: {$path}");
        }

        return $extension;
    }

    private function referencedMediaPaths(array $paths, ?Model $except): array
    {
        if ($paths === []) {
            return [];
        }

        $paths = array_values(array_unique($paths));
        $references = MediaCategory::withTrashed()
            ->whereIn('image', $paths)
            ->when($except instanceof MediaCategory, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->pluck('image')
            ->all();
        $references = [
            ...$references,
            ...MediaAlbum::withTrashed()
                ->whereIn('cover_image', $paths)
                ->when($except instanceof MediaAlbum, fn ($query) => $query->whereKeyNot($except->getKey()))
                ->pluck('cover_image')
                ->all(),
            ...MediaAlbumImage::withTrashed()
                ->where(fn ($query) => $query->whereIn('image', $paths)->orWhereIn('thumbnail', $paths))
                ->when($except instanceof MediaAlbumImage, fn ($query) => $query->whereKeyNot($except->getKey()))
                ->get(['image', 'thumbnail'])
                ->flatMap(fn (MediaAlbumImage $image): array => [$image->image, $image->thumbnail])
                ->all(),
            ...MediaVideo::withTrashed()
                ->where(fn ($query) => $query->whereIn('video_path', $paths)->orWhereIn('thumbnail', $paths))
                ->when($except instanceof MediaVideo, fn ($query) => $query->whereKeyNot($except->getKey()))
                ->get(['video_path', 'thumbnail'])
                ->flatMap(fn (MediaVideo $video): array => [$video->video_path, $video->thumbnail])
                ->all(),
        ];

        return array_values(array_unique(array_filter($references)));
    }

    private function removeEmptyMediaDirectories(string $directory): void
    {
        $disk = Storage::disk('public');

        while (str_starts_with($directory, 'media/')) {
            if ($disk->files($directory) || $disk->directories($directory)) {
                return;
            }

            $disk->deleteDirectory($directory);
            $directory = dirname($directory);
        }
    }

    /**
     * Get all active categories.
     */
    public function categories(): Collection
    {
        return MediaCategory::query()
            ->where('is_active', true)
            ->withCount([
                'albums' => fn ($query) => $query->where('status', 'published'),
                'videos' => fn ($query) => $query->where('status', 'published'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get();
    }

    /**
     * Get a single category.
     */
    public function category(string $slug): MediaCategory
    {
        return MediaCategory::query()
            ->where('is_active', true)
            ->withCount([
                'albums' => fn ($query) => $query->where('status', 'published'),
                'videos' => fn ($query) => $query->where('status', 'published'),
            ])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /**
     * Get paginated published albums.
     */
    public function albums(array $filters = []): LengthAwarePaginator
    {
        $query = MediaAlbum::query()
            ->where('status', 'published')
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with([
                'category:id,name_en,name_bn,name_ar,slug',
                'images:id,album_id,image,sort_order',
            ])
            ->withCount('images');

        // Category filter
        if (! empty($filters['category'])) {
            $query->whereHas('category', function ($q) use ($filters) {
                $q->where('slug', $filters['category'])
                    ->where('is_active', true);
            });
        }

        // Year filter
        if (! empty($filters['year'])) {
            $query->whereYear('event_date', $filters['year']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('event_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('event_date', '<=', $filters['date_to']);
        }

        // Search filter
        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                foreach ([
                    'title_en',
                    'title_bn',
                    'title_ar',
                    'event_name_en',
                    'event_name_bn',
                    'event_name_ar',
                    'location_en',
                    'location_bn',
                    'location_ar',
                    'description_en',
                    'description_bn',
                    'description_ar',
                    'district',
                    'upazila',
                ] as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }

                $q->orWhereHas('category', function ($categoryQuery) use ($search) {
                    $categoryQuery->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%");
                });
            });
        }

        // Featured filter
        if (isset($filters['featured'])) {
            $query->where('is_featured', (bool) $filters['featured']);
        }

        // Sorting
        switch ($filters['sort'] ?? 'latest') {
            case 'oldest':
                $query->orderBy('event_date')->orderBy('id');
                break;
            case 'title_asc':
                $query->orderBy('title_en')->orderBy('id');
                break;
            case 'title_desc':
                $query->orderByDesc('title_en')->orderByDesc('id');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->orderByDesc('event_date')->orderByDesc('id');
                break;
            case 'sort_order':
                $query->orderBy('sort_order')->orderByDesc('event_date')->orderBy('id');
                break;
            default:
                $query->orderByDesc('event_date')->orderByDesc('id');
                break;
        }

        $paginator = $query->paginate(
            min((int) ($filters['per_page'] ?? 12), 48)
        )->withQueryString();

        $paginator->getCollection()->each(function (MediaAlbum $album): void {
            if (! filled($album->cover_image)) {
                $album->cover_image = $album->images->sortBy('sort_order')->first()?->image;
            }
        });

        return $paginator;
    }

    /**
     * Get a single published album.
     */
    public function album(string $slug): MediaAlbum
    {
        $album = MediaAlbum::query()
            ->where('status', 'published')
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with([
                'category:id,name_en,name_bn,name_ar,slug',
                'images:id,album_id,image,sort_order',
            ])
            ->withCount('images')
            ->where('slug', $slug)
            ->firstOrFail();

        if (! filled($album->cover_image)) {
            $album->cover_image = $album->images->sortBy('sort_order')->first()?->image;
        }

        return $album;
    }

    /**
     * Get paginated images of an album.
     */
    public function albumImages(
        string $slug,
        int $perPage = 24
    ): LengthAwarePaginator {
        $album = $this->album($slug);

        return $album->images()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(min($perPage, 60))
            ->withQueryString();
    }

    /**
     * Get paginated published videos.
     */
    public function videos(array $filters = []): LengthAwarePaginator
    {
        $query = MediaVideo::query()
            ->where('status', 'published')
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with('category:id,name_en,name_bn,name_ar,slug');

        if (! empty($filters['category'])) {
            $query->whereHas('category', function ($q) use ($filters) {
                $q->where('slug', $filters['category'])
                    ->where('is_active', true);
            });
        }

        if (! empty($filters['year'])) {
            $query->whereYear('event_date', $filters['year']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('event_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('event_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                foreach ([
                    'title_en',
                    'title_bn',
                    'title_ar',
                    'event_name_en',
                    'event_name_bn',
                    'event_name_ar',
                    'location_en',
                    'location_bn',
                    'location_ar',
                    'description_en',
                    'description_bn',
                    'description_ar',
                ] as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }

                $q->orWhereHas('category', function ($categoryQuery) use ($search) {
                    $categoryQuery->where('name_en', 'like', "%{$search}%")
                        ->orWhere('name_bn', 'like', "%{$search}%")
                        ->orWhere('name_ar', 'like', "%{$search}%");
                });
            });
        }

        if (isset($filters['featured'])) {
            $query->where('is_featured', (bool) $filters['featured']);
        }

        switch ($filters['sort'] ?? 'latest') {
            case 'oldest':
                $query->orderBy('event_date')->orderBy('id');
                break;
            case 'title_asc':
                $query->orderBy('title_en')->orderBy('id');
                break;
            case 'title_desc':
                $query->orderByDesc('title_en')->orderByDesc('id');
                break;
            case 'featured':
                $query->orderByDesc('is_featured')->orderByDesc('event_date')->orderByDesc('id');
                break;
            case 'sort_order':
                $query->orderBy('sort_order')->orderByDesc('event_date')->orderBy('id');
                break;
            default:
                $query->orderByDesc('event_date')->orderByDesc('id');
                break;
        }

        return $query->paginate(
            min((int) ($filters['per_page'] ?? 12), 48)
        )->withQueryString();
    }

    /**
     * Get a single published video.
     */
    public function video(string $slug): MediaVideo
    {
        return MediaVideo::query()
            ->where('status', 'published')
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with('category:id,name_en,name_bn,name_ar,slug')
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
