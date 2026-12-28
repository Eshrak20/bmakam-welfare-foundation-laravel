<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AboutUsImage extends Model
{
    protected $fillable = ['about_us_id', 'image', 'alt_text', 'caption', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'alt_text' => 'array',
            'caption' => 'array',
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
        static::updating(function (AboutUsImage $record): void {
            if ($record->isDirty('image')) {
                $old = $record->getOriginal('image');
                if (filled($old) && $old !== $record->image) {
                    Storage::disk('public')->delete($old);
                }
            }
        });

        static::deleting(function (AboutUsImage $record): void {
            if (filled($record->image)) {
                Storage::disk('public')->delete($record->image);
            }
        });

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
