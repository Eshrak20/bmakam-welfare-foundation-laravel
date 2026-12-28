<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class AboutUsStatistic extends Model
{
    protected $fillable = ['about_us_id', 'label', 'value', 'description', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'label' => 'array',
            'description' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function aboutUs(): BelongsTo
    {
        return $this->belongsTo(AboutUs::class);
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            foreach (['en', 'bn', 'ar'] as $language) {
                Cache::forget("public:about-us:{$language}");
            }
        });
        static::deleted(function (): void {
            foreach (['en', 'bn', 'ar'] as $language) {
                Cache::forget("public:about-us:{$language}");
            }
        });
    }
}
