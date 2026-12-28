<?php

namespace Tests\Feature;

use App\Models\MediaAlbum;
use App\Models\MediaCategory;
use App\Models\MediaVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_album_list_searches_and_filters_by_an_inclusive_event_date_range(): void
    {
        $category = $this->createCategory();

        $this->createAlbum($category, 'Tree planting', 'tree-planting', '2025-03-01');
        $this->createAlbum($category, 'Tree cleanup', 'tree-cleanup', '2025-06-01');
        $this->createAlbum($category, 'Tree harvest', 'tree-harvest', '2024-12-31');
        $this->createAlbum($category, 'Winter relief', 'winter-relief', '2025-04-15');

        $response = $this->getJson('/api/v1/media/albums?search=Tree&date_from=2025-01-01&date_to=2025-12-31&sort=title_asc');

        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.slug', 'tree-cleanup')
            ->assertJsonPath('data.1.slug', 'tree-planting');
    }

    public function test_video_list_supports_date_filters_featured_sort_and_featured_filter(): void
    {
        $category = $this->createCategory();

        $this->createVideo($category, 'Featured older video', 'featured-older', '2025-04-01', true);
        $this->createVideo($category, 'Regular newer video', 'regular-newer', '2025-05-01', false);
        $this->createVideo($category, 'Outside range video', 'outside-range', '2024-12-31', true);

        $response = $this->getJson('/api/v1/media/videos?date_from=2025-01-01&date_to=2025-12-31&sort=featured');

        $response->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.slug', 'featured-older')
            ->assertJsonPath('data.1.slug', 'regular-newer');

        $filteredResponse = $this->getJson('/api/v1/media/videos?featured=1&sort=oldest');

        $filteredResponse->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.slug', 'outside-range')
            ->assertJsonPath('data.1.slug', 'featured-older');
    }

    public function test_media_date_range_rejects_invalid_dates_and_reversed_ranges(): void
    {
        $this->getJson('/api/v1/media/albums?date_from=2025-02-01&date_to=2025-01-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);

        $this->getJson('/api/v1/media/videos?date_from=not-a-date')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_from']);

        $this->getJson('/api/v1/media/albums?date_to=2025-01-01')
            ->assertOk();
    }

    private function createCategory(): MediaCategory
    {
        return MediaCategory::create([
            'name_en' => 'Community Care',
            'name_bn' => 'কমিউনিটি কেয়ার',
            'slug' => 'community-care',
        ]);
    }

    private function createAlbum(
        MediaCategory $category,
        string $title,
        string $slug,
        string $eventDate,
    ): MediaAlbum {
        return MediaAlbum::create([
            'category_id' => $category->id,
            'title_en' => $title,
            'slug' => $slug,
            'event_date' => $eventDate,
            'status' => 'published',
        ]);
    }

    private function createVideo(
        MediaCategory $category,
        string $title,
        string $slug,
        string $eventDate,
        bool $featured,
    ): MediaVideo {
        return MediaVideo::create([
            'category_id' => $category->id,
            'title_en' => $title,
            'slug' => $slug,
            'event_date' => $eventDate,
            'is_featured' => $featured,
            'status' => 'published',
        ]);
    }
}
