<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MediaAlbum;
use App\Models\MediaCategory;
use App\Models\MediaVideo;
use App\Models\Patient;
use App\Models\Section;
use App\Models\SectionEntry;
use App\Models\TreatmentCase;
use App\Services\RecordCloneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecordCloneServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_and_doctor_clones_get_new_codes_and_independent_private_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('medical/patient.png', 'patient photo');
        Storage::disk('local')->put('medical/doctor.png', 'doctor photo');

        $patient = Patient::create([
            'full_name' => 'Private patient',
            'photograph_path' => 'medical/patient.png',
        ]);
        $doctor = Doctor::create([
            'full_name' => 'Case doctor',
            'profile_image_path' => 'medical/doctor.png',
            'is_active' => true,
            'public_profile_approved' => true,
            'public_contact_approved' => true,
        ]);

        $patientCopy = app(RecordCloneService::class)->duplicate($patient);
        $doctorCopy = app(RecordCloneService::class)->duplicate($doctor);

        $this->assertNotSame($patient->id, $patientCopy->id);
        $this->assertNotSame($patient->patient_code, $patientCopy->patient_code);
        $this->assertFalse($patientCopy->is_active);
        $this->assertNotSame($patient->photograph_path, $patientCopy->photograph_path);
        Storage::disk('local')->assertExists($patientCopy->photograph_path);

        $this->assertNotSame($doctor->id, $doctorCopy->id);
        $this->assertNotSame($doctor->doctor_code, $doctorCopy->doctor_code);
        $this->assertFalse($doctorCopy->is_active);
        $this->assertFalse($doctorCopy->public_profile_approved);
        $this->assertFalse($doctorCopy->public_contact_approved);
        $this->assertNotSame($doctor->profile_image_path, $doctorCopy->profile_image_path);
        Storage::disk('local')->assertExists($doctorCopy->profile_image_path);
    }

    public function test_treatment_case_clone_gets_fresh_identifiers_and_unapproved_private_children(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('treatment-cases/image.png', $this->pngContents());
        Storage::disk('local')->put('treatment-cases/report.pdf', "%PDF-1.4\nMedical report");

        $patient = Patient::create(['full_name' => 'Private patient']);
        $doctor = Doctor::create(['full_name' => 'Case doctor']);
        $case = TreatmentCase::create([
            'patient_id' => $patient->id,
            'title' => 'Treatment plan',
            'status' => 'published',
            'consent_status' => 'consented',
            'consent_at' => now(),
            'consent_notes' => 'Original consent',
            'publication_approved' => true,
            'publication_approved_at' => now(),
            'published_at' => now(),
            'public_name_approved' => true,
            'publish_patient_age' => true,
            'publish_patient_gender' => true,
        ]);
        $case->doctors()->attach($doctor->id, ['role' => 'Lead doctor', 'sort_order' => 2]);
        $case->images()->create([
            'file_path' => 'treatment-cases/image.png',
            'caption' => 'Original image',
            'is_public' => true,
            'public_approved' => true,
        ]);
        $case->documents()->create([
            'title' => 'Medical report',
            'file_path' => 'treatment-cases/report.pdf',
            'is_public' => true,
            'public_approved' => true,
        ]);

        $copy = app(RecordCloneService::class)->duplicate($case);

        $this->assertNotSame($case->id, $copy->id);
        $this->assertNotSame($case->case_code, $copy->case_code);
        $this->assertNotSame($case->slug, $copy->slug);
        $this->assertSame('draft', $copy->status->value);
        $this->assertSame('pending', $copy->consent_status->value);
        $this->assertFalse($copy->publication_approved);
        $this->assertNull($copy->consent_at);
        $this->assertNull($copy->consent_notes);
        $this->assertSame($doctor->id, $copy->doctors()->first()->id);
        $this->assertSame('Lead doctor', $copy->doctors()->first()->pivot->role);

        $imageCopy = $copy->images()->firstOrFail();
        $documentCopy = $copy->documents()->firstOrFail();
        $this->assertNotSame('treatment-cases/image.png', $imageCopy->file_path);
        $this->assertNotSame('treatment-cases/report.pdf', $documentCopy->file_path);
        $this->assertFalse($imageCopy->is_public);
        $this->assertFalse($imageCopy->public_approved);
        $this->assertFalse($documentCopy->is_public);
        $this->assertFalse($documentCopy->public_approved);
        Storage::disk('local')->assertExists($imageCopy->file_path);
        Storage::disk('local')->assertExists($documentCopy->file_path);
    }

    public function test_section_entry_clone_copies_gallery_and_uses_a_unique_slug(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('section/cover.png', $this->pngContents());
        Storage::disk('public')->put('section/gallery.png', $this->pngContents());

        $category = $this->createMediaCategory();
        $section = Section::create(['title_en' => 'Programs', 'slug' => 'programs']);
        $entry = SectionEntry::create([
            'section_id' => $section->id,
            'media_category_id' => $category->id,
            'title_en' => 'Community support',
            'slug' => 'community-support',
            'cover_image' => 'section/cover.png',
            'status' => 'published',
            'show_on_home' => true,
            'is_featured' => true,
        ]);
        $entry->images()->create([
            'image' => 'section/gallery.png',
            'caption_en' => 'Community event',
        ]);

        $copy = app(RecordCloneService::class)->duplicate($entry);
        $imageCopy = $copy->images()->firstOrFail();

        $this->assertNotSame($entry->id, $copy->id);
        $this->assertNotSame($entry->slug, $copy->slug);
        $this->assertSame('draft', $copy->status->value);
        $this->assertFalse($copy->show_on_home);
        $this->assertFalse($copy->is_featured);
        $this->assertNotSame($entry->cover_image, $copy->cover_image);
        $this->assertNotSame('section/gallery.png', $imageCopy->image);
        Storage::disk('public')->assertExists($copy->cover_image);
        Storage::disk('public')->assertExists($imageCopy->image);
    }

    public function test_album_and_video_clones_have_unique_slugs_and_independent_media(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('albums/cover.png', $this->pngContents());
        Storage::disk('public')->put('albums/photo.png', $this->pngContents());
        Storage::disk('public')->put('videos/event.mp4', 'video');
        Storage::disk('public')->put('videos/thumbnail.png', $this->pngContents());

        $category = $this->createMediaCategory();
        $album = MediaAlbum::create([
            'category_id' => $category->id,
            'title_en' => 'Community event',
            'slug' => 'community-event',
            'cover_image' => 'albums/cover.png',
            'status' => 'published',
            'is_featured' => true,
        ]);
        $album->images()->create([
            'image' => 'albums/photo.png',
            'thumbnail' => 'albums/photo.png',
            'caption_en' => 'Event photograph',
        ]);
        $video = MediaVideo::create([
            'category_id' => $category->id,
            'title_en' => 'Community video',
            'slug' => 'community-video',
            'video_type' => 'uploaded',
            'video_path' => 'videos/event.mp4',
            'thumbnail' => 'videos/thumbnail.png',
            'status' => 'published',
            'is_featured' => true,
        ]);

        $albumCopy = app(RecordCloneService::class)->duplicate($album);
        $videoCopy = app(RecordCloneService::class)->duplicate($video);
        $imageCopy = $albumCopy->images()->firstOrFail();

        $this->assertNotSame($album->id, $albumCopy->id);
        $this->assertNotSame($album->slug, $albumCopy->slug);
        $this->assertSame('draft', $albumCopy->status);
        $this->assertFalse($albumCopy->is_featured);
        $this->assertNotSame($album->cover_image, $albumCopy->cover_image);
        $this->assertNotSame('albums/photo.png', $imageCopy->image);
        $this->assertNotSame('albums/photo.png', $imageCopy->thumbnail);

        $this->assertNotSame($video->id, $videoCopy->id);
        $this->assertNotSame($video->slug, $videoCopy->slug);
        $this->assertSame('draft', $videoCopy->status);
        $this->assertFalse($videoCopy->is_featured);
        $this->assertNotSame($video->video_path, $videoCopy->video_path);
        $this->assertNotSame($video->thumbnail, $videoCopy->thumbnail);
        Storage::disk('public')->assertExists($albumCopy->cover_image);
        Storage::disk('public')->assertExists($imageCopy->image);
        Storage::disk('public')->assertExists($videoCopy->video_path);
        Storage::disk('public')->assertExists($videoCopy->thumbnail);
    }

    private function createMediaCategory(): MediaCategory
    {
        return MediaCategory::create([
            'name_en' => 'Community',
            'name_bn' => 'কমিউনিটি',
            'slug' => 'community',
        ]);
    }

    private function pngContents(): string
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==',
            true,
        );

        if ($contents === false) {
            throw new \RuntimeException('Unable to decode the test image fixture.');
        }

        return $contents;
    }
}
