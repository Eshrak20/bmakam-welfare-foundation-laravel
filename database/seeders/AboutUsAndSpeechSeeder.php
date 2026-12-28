<?php

namespace Database\Seeders;

use App\Models\AboutUs;
use App\Models\Speech;
use Illuminate\Database\Seeder;

class AboutUsAndSpeechSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') && ! app()->environment('testing')) {
            return;
        }

        if (! AboutUs::query()->exists()) {
            AboutUs::create([
                'title' => ['en' => 'Sample About Us', 'bn' => null, 'ar' => null],
                'description' => ['en' => 'Development-only sample description. Replace with foundation-approved content.'],
                'mission_title' => ['en' => 'Sample Mission'],
                'mission_description' => ['en' => 'Development-only sample mission.'],
                'vision_title' => ['en' => 'Sample Vision'],
                'vision_description' => ['en' => 'Development-only sample vision.'],
                'is_published' => false,
            ]);
        }

        if (! Speech::query()->exists()) {
            Speech::create([
                'speaker_type' => 'chairman',
                'speaker_name' => ['en' => 'Sample Chairman'],
                'designation' => ['en' => 'Chairman'],
                'title' => ['en' => 'Sample Development Speech'],
                'description' => ['en' => 'Development-only sample speech description.'],
                'speech_content' => ['en' => '<p>Development-only sample speech. Replace with official content.</p>'],
                'is_published' => false,
            ]);
        }
    }
}
