<?php

namespace App\Models;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MediaAlbum extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'title_en',
        'title_bn',
        'title_ar',
        'slug',
        'event_name_en',
        'event_name_bn',
        'event_name_ar',
        'event_date',
        'location_en',
        'location_bn',
        'location_ar',
        'district',
        'upazila',
        'description_en',
        'description_bn',
        'description_ar',
        'cover_image',
        'is_featured',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MediaCategory::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(MediaAlbumImage::class, 'album_id');
    }

    protected static function booted(): void
    {
        static::creating(function (MediaAlbum $album): void {
            $album->slug = static::uniqueSlug(
                $album->slug ?: $album->title_en ?: $album->title_bn ?: $album->title_ar,
            );
        });

        static::updating(function (MediaAlbum $album): void {
            if ($album->isDirty('slug') && filled($album->slug)) {
                $album->slug = static::uniqueSlug($album->slug, $album->getKey());
            }

            if ($album->isDirty('cover_image')) {
                app(MediaService::class)->deleteFilesAndEmptyDirectories([
                    $album->getOriginal('cover_image'),
                ], $album);
            }
        });

        static::forceDeleting(function (MediaAlbum $album): void {
            app(MediaService::class)->deleteFilesAndEmptyDirectories([$album->cover_image], $album);

            $album->images()->withTrashed()->get()->each(function (MediaAlbumImage $image): void {
                $image->forceDelete();
            });
        });

        static::forceDeleted(function (MediaAlbum $album): void {
            app(MediaService::class)->deleteFilesAndEmptyDirectories([$album->cover_image]);
        });
    }

    public static function uniqueSlug(?string $value, ?int $ignoreId = null): string
    {
        $slug = Str::slug($value ?: '') ?: 'album-'.Str::lower(Str::random(8));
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
}
