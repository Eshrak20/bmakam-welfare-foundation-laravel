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
            ['name_bn' => 'বন্যার্ত পুনর্বাসন', 'name_en' => 'Flood Rehabilitation', 'slug' => 'flood-rehabilitation'],
            ['name_bn' => 'দক্ষতাভিত্তিক উদ্যোক্তা তৈরি', 'name_en' => 'Skills-Based Entrepreneurship', 'slug' => 'skills-based-entrepreneurship'],
            ['name_bn' => 'বি-মাকাম ডেভেলপমেন্ট ইনস্টিটিউট', 'name_en' => 'B-MAKAM Skill Development Institute', 'slug' => 'as-sunnah-skill-development-institute'],
            ['name_bn' => 'ইমাম প্রশিক্ষণ', 'name_en' => 'Imam Training', 'slug' => 'imam-training'],
            ['name_bn' => 'খাদ্য বিতরণ', 'name_en' => 'Food Distribution', 'slug' => 'food-distribution'],
            ['name_bn' => 'স্বাবলম্বীকরণ', 'name_en' => 'Self-Reliance', 'slug' => 'self-reliance'],

            ['name_bn' => 'সামাজিক উন্নয়ন', 'name_en' => 'Social Development', 'slug' => 'social-development'],
            ['name_bn' => 'স্বাস্থ্যসেবা ক্যাম্প', 'name_en' => 'Health Camp', 'slug' => 'health-camp'],
            ['name_bn' => 'বিনামূল্যে চিকিৎসা', 'name_en' => 'Free Medical Treatment', 'slug' => 'free-medical-treatment'],
            ['name_bn' => 'চিকিৎসা সহায়তা', 'name_en' => 'Medical Assistance', 'slug' => 'medical-assistance'],
            ['name_bn' => 'শিক্ষাবৃত্তি প্রদান', 'name_en' => 'Scholarship Distribution', 'slug' => 'scholarship-distribution'],
            ['name_bn' => 'শিক্ষা সহায়তা', 'name_en' => 'Educational Support', 'slug' => 'educational-support'],
            ['name_bn' => 'জরুরি ত্রাণ সহায়তা', 'name_en' => 'Emergency Relief', 'slug' => 'emergency-relief'],
            ['name_bn' => 'এতিম শিশু সহায়তা', 'name_en' => 'Orphan Support', 'slug' => 'orphan-support'],
            ['name_bn' => 'শিশু শিক্ষা', 'name_en' => 'Child Education', 'slug' => 'child-education'],
            ['name_bn' => 'শিশু কল্যাণ', 'name_en' => 'Child Welfare', 'slug' => 'child-welfare'],
            ['name_bn' => 'কারিগরি প্রশিক্ষণ', 'name_en' => 'Vocational Training', 'slug' => 'vocational-training'],
            ['name_bn' => 'কর্মসংস্থান সৃষ্টি', 'name_en' => 'Job Placement', 'slug' => 'job-placement'],
            ['name_bn' => 'ক্যারিয়ার উন্নয়ন', 'name_en' => 'Career Development', 'slug' => 'career-development'],
            ['name_bn' => 'গবেষণা কার্যক্রম', 'name_en' => 'Research Activities', 'slug' => 'research-activities'],
            ['name_bn' => 'প্রযুক্তি উদ্ভাবন', 'name_en' => 'Technology Innovation', 'slug' => 'technology-innovation'],
            ['name_bn' => 'নবায়নযোগ্য জ্বালানি', 'name_en' => 'Renewable Energy', 'slug' => 'renewable-energy'],
            ['name_bn' => 'পরিবেশ সংরক্ষণ', 'name_en' => 'Environmental Conservation', 'slug' => 'environmental-conservation'],
            ['name_bn' => 'বর্জ্য ব্যবস্থাপনা', 'name_en' => 'Waste Management', 'slug' => 'waste-management'],
            ['name_bn' => 'অবকাঠামো উন্নয়ন', 'name_en' => 'Infrastructure Development', 'slug' => 'infrastructure-development'],
            ['name_bn' => 'প্রাতিষ্ঠানিক সক্ষমতা উন্নয়ন', 'name_en' => 'Institutional Capacity Building', 'slug' => 'institutional-capacity-building'],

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
