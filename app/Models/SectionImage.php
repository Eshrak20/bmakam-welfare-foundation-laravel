<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\Sections\SectionMediaService;

class SectionImage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'section_entry_id', 'image',
        'caption_en', 'caption_bn', 'caption_ar',
        'description_en', 'description_bn', 'description_ar',
        'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sectionEntry(): BelongsTo
    {
        return $this->belongsTo(SectionEntry::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected static function booted(): void
    {
        static::updating(function (SectionImage $image): void {
            if ($image->isDirty('image')) {
                app(SectionMediaService::class)->replace(
                    $image->getOriginal('image'),
                    $image->image,
                );
            }
        });

        static::forceDeleting(function (SectionImage $image): void {
            app(SectionMediaService::class)->deleteAfterCommit($image->image);
        });
    }
}
