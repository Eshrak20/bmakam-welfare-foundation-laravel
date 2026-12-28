<?php

namespace Database\Seeders;

use App\Models\MediaCategory;
use Illuminate\Database\Seeder;

class MediaCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name_bn' => 'বৃক্ষরোপণ', 'name_en' => 'Tree Plantation', 'slug' => 'tree-plantation'],
            ['name_bn' => 'ইফতার বিতরণ', 'name_en' => 'Iftar Distribution', 'slug' => 'iftar-distribution'],
            ['name_bn' => 'বন্যার্তদের মধ্যে ত্রাণ বিতরণ', 'name_en' => 'Flood Relief Distribution', 'slug' => 'flood-relief-distribution'],
            ['name_bn' => 'শীতবস্ত্র বিতরণ', 'name_en' => 'Winter Clothing Distribution', 'slug' => 'winter-clothing-distribution'],
            ['name_bn' => 'নিরাপদ পানি', 'name_en' => 'Safe Drinking Water', 'slug' => 'safe-drinking-water'],
            ['name_bn' => 'হজ প্রশিক্ষণ', 'name_en' => 'Hajj Training', 'slug' => 'hajj-training'],
            ['name_bn' => 'বন্যার্ত পুনর্বাসন', 'name_en' => 'Flood Rehabilitation', 'slug' => 'flood-rehabilitation'],
            ['name_bn' => 'দক্ষতাভিত্তিক উদ্যোক্তা তৈরি', 'name_en' => 'Skills-Based Entrepreneurship', 'slug' => 'skills-based-entrepreneurship'],
            ['name_bn' => 'আস-সুন্নাহ স্কিল ডেভেলপমেন্ট ইনস্টিটিউট', 'name_en' => 'As-Sunnah Skill Development Institute', 'slug' => 'as-sunnah-skill-development-institute'],
            ['name_bn' => 'ইভেন্ট', 'name_en' => 'Events', 'slug' => 'events'],
            ['name_bn' => 'সবার জন্য কুরবানী', 'name_en' => 'Qurbani for Everyone', 'slug' => 'qurbani-for-everyone'],
            ['name_bn' => 'ইমাম প্রশিক্ষণ', 'name_en' => 'Imam Training', 'slug' => 'imam-training'],
            ['name_bn' => 'খাদ্য বিতরণ', 'name_en' => 'Food Distribution', 'slug' => 'food-distribution'],
            ['name_bn' => 'স্বাবলম্বীকরণ', 'name_en' => 'Self-Reliance', 'slug' => 'self-reliance'],
        ];

        foreach ($categories as $index => $category) {
            MediaCategory::withTrashed()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    ...$category,
                    'name_ar' => null,
                    'sort_order' => ($index + 1) * 10,
                    'is_featured' => false,
                    'is_active' => true,
                ],
            );
        }
    }
}
