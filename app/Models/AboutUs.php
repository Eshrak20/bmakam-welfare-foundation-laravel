<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class AboutUs extends Model
{
    protected $table = 'about_us';

    protected $fillable = [
        'title', 'description', 'mission_title', 'mission_description',
        'vision_title', 'vision_description', 'main_image', 'is_published',
        'published_at', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'description' => 'array',
            'mission_title' => 'array',
            'mission_description' => 'array',
            'vision_title' => 'array',
            'vision_description' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function values(): HasMany
    {
        return $this->hasMany(AboutUsValue::class)->orderBy('sort_order');
    }

    public function statistics(): HasMany
    {
        return $this->hasMany(AboutUsStatistic::class)->orderBy('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(AboutUsImage::class)->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected static function booted(): void
    {
        static::creating(function (AboutUs $record): void {
            if (auth()->check()) {
                $record->created_by ??= auth()->id();
                $record->updated_by ??= auth()->id();
            }
            if ($record->is_published) {
                static::where('is_published', true)->update([
                    'is_published' => false,
                    'published_at' => null,
                ]);
            }
        });

        static::updating(function (AboutUs $record): void {
            if (auth()->check()) {
                $record->updated_by = auth()->id();
            }
            if ($record->isDirty('main_image')) {
                $old = $record->getOriginal('main_image');
                if (filled($old) && $old !== $record->main_image) {
                    Storage::disk('public')->delete($old);
                }
            }
            if ($record->is_published && $record->isDirty('is_published')) {
                static::whereKeyNot($record->getKey())->where('is_published', true)->update([
                    'is_published' => false,
                    'published_at' => null,
                ]);
            }
        });

        static::saved(function (): void {
            foreach (['en', 'bn', 'ar'] as $language) {
                Cache::forget("public:about-us:{$language}");
            }
        });
        static::deleting(function (AboutUs $record): void {
            if (filled($record->main_image)) {
                Storage::disk('public')->delete($record->main_image);
            }
            foreach ($record->images()->pluck('image') as $path) {
                if (filled($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        });
        static::deleted(function (): void {
            foreach (['en', 'bn', 'ar'] as $language) {
                Cache::forget("public:about-us:{$language}");
            }
        });
    }
}
