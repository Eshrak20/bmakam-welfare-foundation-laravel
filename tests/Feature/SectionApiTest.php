<?php

namespace Tests\Feature;

use App\Models\MediaCategory;
use App\Models\Section;
use App\Models\SectionEntry;
use App\Models\SectionImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SectionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_section_api_hides_inactive_draft_archived_and_inactive_entries(): void
    {
        $category = MediaCategory::create([
            'name_en' => 'Education',
            'name_bn' => 'শিক্ষা',
            'slug' => 'education',
            'is_active' => true,
        ]);

        $section = Section::create([
            'title_en' => 'Programs',
            'title_bn' => 'কার্যক্রম',
            'slug' => 'programs',
            'is_active' => true,
        ]);

        $published = SectionEntry::create([
            'section_id' => $section->id,
            'media_category_id' => $category->id,
            'title_en' => 'Education for All',
            'title_bn' => 'সবার জন্য শিক্ষা',
            'slug' => 'education-for-all',
            'status' => 'published',
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);
        SectionEntry::create([
            'section_id' => $section->id,
            'media_category_id' => $category->id,
            'title_en' => 'Draft entry',
            'slug' => 'draft-entry',
            'status' => 'draft',
        ]);
        SectionEntry::create([
            'section_id' => $section->id,
            'media_category_id' => $category->id,
            'title_en' => 'Inactive entry',
            'slug' => 'inactive-entry',
            'status' => 'published',
            'is_active' => false,
        ]);

        SectionImage::create([
            'section_entry_id' => $published->id,
            'image' => 'media/section-entries/gallery/active.jpg',
            'caption_en' => 'Active image',
            'caption_bn' => 'সক্রিয় ছবি',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        SectionImage::create([
            'section_entry_id' => $published->id,
            'image' => 'media/section-entries/gallery/inactive.jpg',
            'is_active' => false,
        ]);

        $this->getJson('/api/v1/sections?lang=bn')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'কার্যক্রম')
            ->assertJsonPath('data.0.entries_count', 1);

        $this->getJson('/api/v1/sections/programs/entries?featured=1&lang=bn')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title.value', 'সবার জন্য শিক্ষা')
            ->assertJsonPath('data.0.slug', 'education-for-all');

        $this->getJson('/api/v1/sections/programs/education-for-all?lang=bn')
            ->assertOk()
            ->assertJsonCount(1, 'data.gallery')
            ->assertJsonPath('data.gallery.0.caption', 'সক্রিয় ছবি');

        $this->getJson('/api/v1/sections/programs/draft-entry')->assertNotFound();
    }

    public function test_entries_use_section_scoped_slugs_and_section_delete_is_restricted(): void
    {
        $category = MediaCategory::create([
            'name_en' => 'Health',
            'name_bn' => 'স্বাস্থ্য',
            'is_active' => true,
        ]);
        $first = Section::create(['title_en' => 'Programs', 'slug' => 'programs']);
        $second = Section::create(['title_en' => 'Projects', 'slug' => 'projects']);

        $entryOne = SectionEntry::create([
            'section_id' => $first->id,
            'media_category_id' => $category->id,
            'title_en' => 'Healthcare',
            'slug' => 'healthcare',
        ]);
        $entryTwo = SectionEntry::create([
            'section_id' => $second->id,
            'media_category_id' => $category->id,
            'title_en' => 'Healthcare',
            'slug' => 'healthcare',
        ]);

        $this->assertSame('healthcare', $entryOne->slug);
        $this->assertSame('healthcare', $entryTwo->slug);

        try {
            app(\App\Services\Sections\SectionService::class)->delete($first);
            $this->fail('Expected section deletion to be restricted.');
        } catch (InvalidArgumentException) {
            $this->assertModelExists($first);
        }
    }

    public function test_missing_translation_falls_back_to_english(): void
    {
        $section = Section::create([
            'title_en' => 'Campaigns',
            'title_bn' => null,
            'title_ar' => null,
        ]);

        $this->getJson('/api/v1/sections/campaigns?lang=ar')
            ->assertOk()
            ->assertJsonPath('data.title', 'Campaigns');
    }
}
