<?php

namespace Tests\Feature;

use App\Models\AboutUs;
use App\Models\Speech;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\RbacSeeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AboutUsAndSpeechCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_us_no_longer_exposes_child_collections_or_admin_routes(): void
    {
        self::assertFalse(Schema::hasTable('about_us_values'));
        self::assertFalse(Schema::hasTable('about_us_statistics'));
        self::assertFalse(Schema::hasTable('about_us_images'));

        AboutUs::create([
            'title' => ['en' => 'About'],
            'description' => ['en' => 'Description'],
            'mission_title' => ['en' => 'Mission'],
            'mission_description' => ['en' => 'Mission description'],
            'vision_title' => ['en' => 'Vision'],
            'vision_description' => ['en' => 'Vision description'],
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->getJson('/api/v1/about-us')
            ->assertOk()
            ->assertJsonMissingPath('data.values')
            ->assertJsonMissingPath('data.statistics')
            ->assertJsonMissingPath('data.images');

        $this->postJson('/api/v1/admin/about-us/1/values')
            ->assertNotFound();
        $this->postJson('/api/v1/admin/about-us/1/statistics')
            ->assertNotFound();
        $this->postJson('/api/v1/admin/about-us/1/images')
            ->assertNotFound();
    }

    public function test_public_about_us_returns_only_published_content_and_falls_back(): void
    {
        $draft = AboutUs::create([
            'title' => ['en' => 'Draft title', 'bn' => null, 'ar' => null],
            'description' => ['en' => 'Draft description'],
            'mission_title' => ['en' => 'Mission'],
            'mission_description' => ['en' => 'Mission description'],
            'vision_title' => ['en' => 'Vision'],
            'vision_description' => ['en' => 'Vision description'],
            'is_published' => false,
        ]);

        $this->getJson('/api/v1/about-us')->assertStatus(404);

        $draft->update(['is_published' => true, 'published_at' => now()]);

        $this->getJson('/api/v1/about-us?lang=bn')
            ->assertOk()
            ->assertJsonPath('data.title', 'Draft title');
    }

    public function test_speech_public_api_hides_drafts_and_future_scheduled_speeches(): void
    {
        Speech::create([
            'speaker_type' => 'chairman',
            'speaker_name' => ['en' => 'Chairman Name'],
            'designation' => ['en' => 'Chairman'],
            'title' => ['en' => 'Chairman Speech'],
            'description' => ['en' => 'Description'],
            'speech_content' => ['en' => '<p>Speech content</p>', 'ar' => 'محتوى الخطاب'],
            'is_published' => false,
        ]);

        Speech::create([
            'speaker_type' => 'president',
            'speaker_name' => ['en' => 'President Name'],
            'designation' => ['en' => 'President'],
            'title' => ['en' => 'Future Speech'],
            'description' => ['en' => 'Description'],
            'speech_content' => ['en' => 'Future content'],
            'is_published' => true,
            'published_at' => now()->addDay(),
        ]);

        $this->getJson('/api/v1/speeches')->assertOk()->assertJsonCount(0, 'data');

        $published = Speech::create([
            'speaker_type' => 'chairman',
            'speaker_name' => ['en' => 'Chairman Name'],
            'designation' => ['en' => 'Chairman'],
            'title' => ['en' => 'Published Speech'],
            'description' => ['en' => 'Description'],
            'speech_content' => ['en' => 'Published content', 'ar' => 'محتوى منشور'],
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $this->getJson('/api/v1/speeches?lang=ar&speaker_type=chairman')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.speech_content', 'محتوى منشور');

        $this->getJson('/api/v1/speeches/'.$published->id)->assertOk();
    }

    public function test_admin_speech_crud_requires_sanctum_authentication(): void
    {
        $this->postJson('/api/v1/admin/speeches', [])
            ->assertUnauthorized();

        $this->seed(RbacSeeder::class);
        $admin = User::factory()->create();
        $role = Role::findOrCreate('Test Content Manager', config('rbac.guard'));
        $role->syncPermissions(Permission::query()->where('guard_name', config('rbac.guard'))->get());
        $admin->assignRole($role);
        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/admin/speeches', [
            'speaker_type' => 'chairman',
            'speaker_name' => ['en' => 'Chairman'],
            'designation' => ['en' => 'Chairman'],
            'title' => ['en' => 'Title'],
            'description' => ['en' => 'Description'],
            'speech_content' => ['en' => '<p>Content</p>', 'ar' => 'المحتوى'],
            'is_published' => false,
        ])->assertCreated()->assertJsonPath('data.speaker_type', 'chairman');
    }
}
