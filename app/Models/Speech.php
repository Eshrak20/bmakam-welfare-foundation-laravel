<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Speech extends Model
{
    protected $fillable = [
        'speaker_type', 'speaker_name', 'designation', 'title', 'description',
        'speech_content', 'speaker_image', 'is_published', 'published_at',
        'sort_order', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'speaker_name' => 'array',
            'designation' => 'array',
            'title' => 'array',
            'description' => 'array',
            'speech_content' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(function (Builder $query): void {
                $query->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    protected static function booted(): void
    {
        static::creating(function (Speech $record): void {
            if (auth()->check()) {
                $record->created_by ??= auth()->id();
                $record->updated_by ??= auth()->id();
            }
        });

        static::updating(function (Speech $record): void {
            if (auth()->check()) {
                $record->updated_by = auth()->id();
            }
            if ($record->isDirty('speaker_image')) {
                $old = $record->getOriginal('speaker_image');
                if (filled($old) && $old !== $record->speaker_image) {
                    Storage::disk('public')->delete($old);
                }
            }
        });

        static::deleting(function (Speech $record): void {
            if (filled($record->speaker_image)) {
                Storage::disk('public')->delete($record->speaker_image);
            }
        });

        static::saved(fn () => Cache::flush());
        static::deleted(fn () => Cache::flush());
    }
}
