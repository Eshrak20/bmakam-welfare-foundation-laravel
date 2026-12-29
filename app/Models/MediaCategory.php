<?php

namespace App\Models;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use LogicException;

class MediaCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name_en',
        'name_bn',
        'name_ar',
        'slug',
        'image',
        'description_en',
        'description_bn',
        'description_ar',
        'sort_order',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (MediaCategory $category): void {
            if ($category->sectionEntries()->exists()) {
                throw new LogicException(
                    'This media category is referenced by section entries. Reassign or delete those entries first.',
                );
            }
        });

        static::creating(function (MediaCategory $category): void {
            $category->slug = static::uniqueSlug(
                filled($category->slug) ? $category->slug : $category->name_en,
            );
        });

        static::updating(function (MediaCategory $category): void {
            if ($category->isDirty('slug') && filled($category->slug)) {
                $category->slug = static::uniqueSlug($category->slug, $category->getKey());
            }

            if ($category->isDirty('image')) {
                app(MediaService::class)->deleteFilesAndEmptyDirectories([
                    $category->getOriginal('image'),
                ], $category);
            }
        });

        static::forceDeleting(function (MediaCategory $category): void {
            if ($category->sectionEntries()->exists()) {
                throw new LogicException(
                    'This media category is referenced by section entries. Reassign or delete those entries first.',
                );
            }

            app(MediaService::class)->deleteFilesAndEmptyDirectories([$category->image], $category);
        });
    }

    public static function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $slug = Str::slug($value) ?: 'category';
        $original = $slug;
        $suffix = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists()) {
            $slug = "{$original}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function albums(): HasMany
    {
        return $this->hasMany(MediaAlbum::class, 'category_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(MediaVideo::class, 'category_id');
    }

    public function sectionEntries(): HasMany
    {
        return $this->hasMany(SectionEntry::class, 'media_category_id');
    }
}
