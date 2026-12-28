<?php

namespace Tests\Feature;

use App\Models\MediaAlbum;
use App\Models\MediaAlbumImage;
use App\Models\MediaCategory;
use App\Services\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_album_photos_are_organized_with_seo_friendly_ordered_names(): void
    {
        Storage::fake('public');

        [, $album] = $this->createAlbum();
        $first = $this->addImage($album, 'first.png', 1);
        $second = $this->addImage($album, 'second.png', 2);

        app(MediaService::class)->organizeAlbumMedia($album);

        $first->refresh();
        $second->refresh();

        $this->assertSame(
            'media/tree-plantation/albums/winter-relief/photos/winter-relief-media-001.png',
            $first->image,
        );
        $this->assertSame(
            'media/tree-plantation/albums/winter-relief/photos/winter-relief-media-002.png',
            $second->image,
        );
        Storage::disk('public')->assertExists($first->image);
        Storage::disk('public')->assertExists($second->image);

        if (extension_loaded('gd')) {
            $this->assertNotNull($first->thumbnail);
            Storage::disk('public')->assertExists($first->thumbnail);
        }
    }

    public function test_reordering_album_photos_keeps_numbered_paths_correct(): void
    {
        Storage::fake('public');

        [, $album] = $this->createAlbum();
        $first = $this->addImage($album, 'first.png', 1);
        $second = $this->addImage($album, 'second.png', 2);
        $service = app(MediaService::class);
        $service->organizeAlbumMedia($album);

        $first->update(['sort_order' => 3]);
        $second->update(['sort_order' => 1]);
        $service->organizeAlbumMedia($album->fresh());

        $this->assertSame(
            'media/tree-plantation/albums/winter-relief/photos/winter-relief-media-002.png',
            $first->fresh()->image,
        );
        $this->assertSame(
            'media/tree-plantation/albums/winter-relief/photos/winter-relief-media-001.png',
            $second->fresh()->image,
        );
        Storage::disk('public')->assertExists($first->fresh()->image);
        Storage::disk('public')->assertExists($second->fresh()->image);
    }

    public function test_empty_draft_album_does_not_create_empty_media_directories(): void
    {
        Storage::fake('public');

        [, $album] = $this->createAlbum();
        app(MediaService::class)->organizeAlbumMedia($album);

        $this->assertDirectoryDoesNotExist(
            Storage::disk('public')->path('media/tree-plantation/albums/winter-relief'),
        );
    }

    public function test_organizing_a_shared_file_preserves_the_other_media_reference(): void
    {
        Storage::fake('public');

        [$category, $album] = $this->createAlbum();
        $image = $this->addImage($album, 'shared.png', 1);
        $category->update(['image' => $image->image]);

        app(MediaService::class)->organizeAlbumMedia($album);

        $image->refresh();
        $this->assertSame('temporary/shared.png', $category->fresh()->image);
        $this->assertNotSame('temporary/shared.png', $image->image);
        Storage::disk('public')->assertExists('temporary/shared.png');
        Storage::disk('public')->assertExists($image->image);
    }

    public function test_soft_deletion_preserves_photo_but_permanent_deletion_cleans_file_and_empty_folders(): void
    {
        Storage::fake('public');

        [, $album] = $this->createAlbum();
        $image = $this->addImage($album, 'photo.png', 1);
        app(MediaService::class)->organizeAlbumMedia($album);
        $image->refresh();
        $path = $image->image;
        $directory = dirname(dirname($path));

        $image->delete();
        Storage::disk('public')->assertExists($path);

        $album->delete();
        Storage::disk('public')->assertExists($path);
        $album->restore();

        $image->forceDelete();
        Storage::disk('public')->assertMissing($path);
        $this->assertDirectoryDoesNotExist(Storage::disk('public')->path($directory));
    }

    public function test_category_image_is_stored_in_a_slug_based_directory(): void
    {
        Storage::fake('public');

        $category = MediaCategory::create([
            'name_en' => 'Tree Plantation',
            'name_bn' => 'বৃক্ষরোপণ',
            'slug' => 'tree-plantation',
        ]);
        $category->image = $this->storeImage('cover.png');
        $category->save();

        app(MediaService::class)->organizeCategoryImage($category);

        $category->refresh();
        $this->assertSame('media/categories/tree-plantation/tree-plantation-cover.png', $category->image);
        Storage::disk('public')->assertExists($category->image);
    }

    private function createAlbum(): array
    {
        $category = MediaCategory::create([
            'name_en' => 'Tree Plantation',
            'name_bn' => 'বৃক্ষরোপণ',
            'slug' => 'tree-plantation',
        ]);

        $album = MediaAlbum::create([
            'category_id' => $category->id,
            'title_en' => 'Winter Relief',
            'slug' => 'winter-relief',
            'status' => 'draft',
        ]);

        return [$category, $album];
    }

    private function addImage(MediaAlbum $album, string $filename, int $sortOrder): MediaAlbumImage
    {
        return $album->images()->create([
            'image' => $this->storeImage($filename),
            'sort_order' => $sortOrder,
        ]);
    }

    private function storeImage(string $filename): string
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==',
            true,
        );

        if ($contents === false) {
            throw new \RuntimeException('Unable to decode the media test image fixture.');
        }

        $path = "temporary/{$filename}";
        Storage::disk('public')->put($path, $contents);

        return $path;
    }
}
