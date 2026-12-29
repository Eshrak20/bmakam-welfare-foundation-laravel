<?php

namespace App\Models;

use App\Enums\Sections\SectionEntryStatus;
use App\Support\Sections\SectionSlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\Sections\SectionMediaService;

class SectionEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'section_id', 'media_category_id',
        'title_en', 'title_bn', 'title_ar', 'slug',
        'short_description_en', 'short_description_bn', 'short_description_ar',
        'description_en', 'description_bn', 'description_ar',
        'cover_image', 'status', 'is_active', 'show_on_home', 'is_featured',
        'sort_order',
        'seo_title_en', 'seo_title_bn', 'seo_title_ar',
        'seo_description_en', 'seo_description_bn', 'seo_description_ar',
    ];

    protected function casts(): array
    {
        return [
            'status' => SectionEntryStatus::class,
            'is_active' => 'boolean',
            'show_on_home' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function mediaCategory(): BelongsTo
    {
        return $this->belongsTo(MediaCategory::class, 'media_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(SectionImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', SectionEntryStatus::Published->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVisibleOnHome(Builder $query): Builder
    {
        return $query->where('show_on_home', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    protected static function booted(): void
    {
        static::creating(function (SectionEntry $entry): void {
            $query = static::query()->where('section_id', $entry->section_id);
            $entry->slug = app(SectionSlugGenerator::class)->uniqueForSection(
                $query,
                filled($entry->slug) ? $entry->slug : $entry->title_en,
            );
        });

        static::updating(function (SectionEntry $entry): void {
            if ($entry->isDirty('slug') || $entry->isDirty('section_id')) {
                $query = static::query()->where('section_id', $entry->section_id);
                $entry->slug = app(SectionSlugGenerator::class)->uniqueForSection(
                    $query,
                    filled($entry->slug) ? $entry->slug : $entry->title_en,
                    $entry->getKey(),
                );
            }

            if ($entry->isDirty('cover_image')) {
                app(SectionMediaService::class)->replace(
                    $entry->getOriginal('cover_image'),
                    $entry->cover_image,
                );
            }
        });

        static::forceDeleting(function (SectionEntry $entry): void {
            app(SectionMediaService::class)->deleteAfterCommit($entry->cover_image);
            $entry->images()->withTrashed()->get()->each(function (SectionImage $image): void {
                $image->forceDelete();
            });
        });
    }
}
