<?php

namespace App\Models;

use App\Services\TreatmentCases\TreatmentFileService;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TreatmentImage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'treatment_case_id', 'file_path', 'caption', 'description', 'image_type',
        'sort_order', 'is_active', 'is_public', 'public_approved',
    ];

    protected $hidden = ['file_path'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'public_approved' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function treatmentCase(): BelongsTo
    {
        return $this->belongsTo(TreatmentCase::class);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('is_public', true)
            ->where('public_approved', true)
            ->whereHas('treatmentCase', fn (Builder $case) => $case->publiclyVisible());
    }

    protected static function booted(): void
    {
        static::saving(function (TreatmentImage $image): void {
            if (! filled($image->file_path) || ! Storage::disk('local')->exists($image->file_path)) {
                return;
            }

            if (! in_array(Storage::disk('local')->mimeType($image->file_path), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw ValidationException::withMessages([
                    'file_path' => 'Only JPG, PNG, and WebP treatment images are accepted.',
                ]);
            }
            if (Storage::disk('local')->size($image->file_path) > 10 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'file_path' => 'Treatment images must not exceed 10 MB.',
                ]);
            }
        });
        static::saved(function (TreatmentImage $image): void {
            TreatmentCase::query()->whereKey($image->treatment_case_id)
                ->whereNotNull('generated_pdf_path')->update(['pdf_outdated_at' => now()]);
        });
        static::created(fn (TreatmentImage $image) => app(AuditLogService::class)->record('treatment_image.created', $image));
        static::updated(function (TreatmentImage $image): void {
            app(AuditLogService::class)->record('treatment_image.updated', $image);
            if ($image->wasChanged(['is_public', 'public_approved', 'is_active'])) {
                app(AuditLogService::class)->record('treatment_image.publication_changed', $image);
            }
        });
        static::updated(function (TreatmentImage $image): void {
            if (array_key_exists('file_path', $image->getPrevious())) {
                app(TreatmentFileService::class)->deletePrivateAfterCommit($image->getPrevious()['file_path']);
            }
        });
        static::deleted(fn (TreatmentImage $image) => app(AuditLogService::class)->record('treatment_image.deleted', $image));
        static::forceDeleted(function (TreatmentImage $image): void {
            app(TreatmentFileService::class)->deletePrivateAfterCommit($image->file_path);
            app(AuditLogService::class)->record('treatment_image.force_deleted', $image);
        });
    }

    public function forceDelete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::forceDelete());
    }
}
