<?php

namespace App\Models;

use App\Support\Sections\SectionSlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\Sections\SectionMediaService;
use LogicException;

class Section extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title_en', 'title_bn', 'title_ar', 'slug',
        'description_en', 'description_bn', 'description_ar',
        'image', 'sort_order', 'is_active', 'show_on_home',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'show_on_home' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SectionEntry::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVisibleOnHome(Builder $query): Builder
    {
        return $query->where('show_on_home', true);
    }

    protected static function booted(): void
    {
        static::deleting(function (Section $section): void {
            if ($section->entries()->exists()) {
                throw new LogicException(
                    'This section has entries. Reassign or delete all entries before deleting the section.',
                );
            }
        });

        static::creating(function (Section $section): void {
            $generator = app(SectionSlugGenerator::class);
            $section->slug = $generator->uniqueForSection(
                static::query(),
                filled($section->slug) ? $section->slug : $section->title_en,
            );
        });

        static::updating(function (Section $section): void {
            if ($section->isDirty('slug') && filled($section->slug)) {
                $section->slug = app(SectionSlugGenerator::class)->uniqueForSection(
                    static::query(),
                    $section->slug,
                    $section->getKey(),
                );
            }

            if ($section->isDirty('image')) {
                app(SectionMediaService::class)->replace(
                    $section->getOriginal('image'),
                    $section->image,
                );
            }
        });
    }
}
