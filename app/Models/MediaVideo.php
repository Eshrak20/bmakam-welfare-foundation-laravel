<?php

namespace App\Models;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MediaVideo extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'title_en',
        'title_bn',
        'title_ar',
        'slug',
        'video_type',
        'video_url',
        'video_id',
        'video_path',
        'thumbnail',
        'duration',
        'event_name_en',
        'event_name_bn',
        'event_name_ar',
        'event_date',
        'location_en',
        'location_bn',
        'location_ar',
        'description_en',
        'description_bn',
        'description_ar',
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
            'duration' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MediaCategory::class, 'category_id');
    }

    protected static function booted(): void
    {
        static::creating(function (MediaVideo $video): void {
            $video->slug = static::uniqueSlug(
                $video->slug ?: $video->title_en ?: $video->title_bn ?: $video->title_ar,
            );
        });

        static::updating(function (MediaVideo $video): void {
            if ($video->isDirty('slug') && filled($video->slug)) {
                $video->slug = static::uniqueSlug($video->slug, $video->getKey());
            }

            foreach (['video_path', 'thumbnail'] as $field) {
                if ($video->isDirty($field)) {
                    app(MediaService::class)->deleteFilesAndEmptyDirectories([
                        $video->getOriginal($field),
                    ], $video);
                }
            }
        });

        static::forceDeleting(function (MediaVideo $video): void {
            app(MediaService::class)->deleteFilesAndEmptyDirectories([$video->video_path, $video->thumbnail], $video);
        });
    }

    public static function uniqueSlug(?string $value, ?int $ignoreId = null): string
    {
        $slug = Str::slug($value ?: '') ?: 'video-'.Str::lower(Str::random(8));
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
