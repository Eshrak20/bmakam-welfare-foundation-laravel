<?php

namespace App\Models;

use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaAlbumImage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'album_id',
        'image',
        'thumbnail',
        'caption_en',
        'caption_bn',
        'caption_ar',
        'alt_en',
        'alt_bn',
        'alt_ar',
        'credit',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(MediaAlbum::class, 'album_id');
    }

    protected static function booted(): void
    {
        static::updating(function (MediaAlbumImage $image): void {
            $paths = [];
            if ($image->isDirty('image')) {
                $paths[] = $image->getOriginal('image');
            }

            if ($image->isDirty('thumbnail')) {
                $paths[] = $image->getOriginal('thumbnail');
            }

            app(MediaService::class)->deleteFilesAndEmptyDirectories($paths, $image);
        });

        static::forceDeleting(function (MediaAlbumImage $image): void {
            app(MediaService::class)->deleteFilesAndEmptyDirectories([$image->image, $image->thumbnail], $image);
        });
    }
}
