<?php

namespace Database\Seeders;

use App\Models\DiseaseType;
use Illuminate\Database\Seeder;

class DiseaseTypeSeeder extends Seeder
{
    public function run(): void
    {
        $diseaseTypes = [
            ['name_en' => 'Diabetes', 'name_bn' => 'ডায়াবেটিস', 'name_ar' => 'السكري', 'slug' => 'diabetes'],
            ['name_en' => 'Heart Disease', 'name_bn' => 'হৃদরোগ', 'name_ar' => 'أمراض القلب', 'slug' => 'heart-disease'],
            ['name_en' => 'High Blood Pressure', 'name_bn' => 'উচ্চ রক্তচাপ', 'name_ar' => 'ارتفاع ضغط الدم', 'slug' => 'high-blood-pressure'],
            ['name_en' => 'Kidney Disease', 'name_bn' => 'কিডনি রোগ', 'name_ar' => 'أمراض الكلى', 'slug' => 'kidney-disease'],
            ['name_en' => 'Cancer', 'name_bn' => 'ক্যান্সার', 'name_ar' => 'السرطان', 'slug' => 'cancer'],
            ['name_en' => 'Asthma', 'name_bn' => 'হাঁপানি', 'name_ar' => 'الربو', 'slug' => 'asthma'],
            ['name_en' => 'Stroke', 'name_bn' => 'স্ট্রোক', 'name_ar' => 'السكتة الدماغية', 'slug' => 'stroke'],
            ['name_en' => 'Liver Disease', 'name_bn' => 'লিভারের রোগ', 'name_ar' => 'أمراض الكبد', 'slug' => 'liver-disease'],
            ['name_en' => 'Arthritis', 'name_bn' => 'বাত', 'name_ar' => 'التهاب المفاصل', 'slug' => 'arthritis'],
            ['name_en' => 'Eye Disease', 'name_bn' => 'চোখের রোগ', 'name_ar' => 'أمراض العيون', 'slug' => 'eye-disease'],
            ['name_en' => 'Neurological Disorder', 'name_bn' => 'স্নায়বিক রোগ', 'name_ar' => 'الاضطرابات العصبية', 'slug' => 'neurological-disorder'],
            ['name_en' => 'Respiratory Disease', 'name_bn' => 'শ্বাসতন্ত্রের রোগ', 'name_ar' => 'أمراض الجهاز التنفسي', 'slug' => 'respiratory-disease'],
            ['name_en' => 'Skin Disease', 'name_bn' => 'চর্মরোগ', 'name_ar' => 'أمراض الجلد', 'slug' => 'skin-disease'],
            ['name_en' => 'Mental Health Disorder', 'name_bn' => 'মানসিক স্বাস্থ্যজনিত সমস্যা', 'name_ar' => 'اضطرابات الصحة النفسية', 'slug' => 'mental-health-disorder'],
            ['name_en' => 'Thyroid Disorder', 'name_bn' => 'থাইরয়েডের সমস্যা', 'name_ar' => 'اضطرابات الغدة الدرقية', 'slug' => 'thyroid-disorder'],
        ];

        foreach ($diseaseTypes as $index => $diseaseType) {
            DiseaseType::withoutEvents(fn () => DiseaseType::firstOrCreate(
                ['slug' => $diseaseType['slug']],
                [
                    ...$diseaseType,
                    'is_active' => true,
                    'sort_order' => ($index + 1) * 10,
                ],
            ));
        }
    }
}
