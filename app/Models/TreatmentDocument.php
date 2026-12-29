<?php

namespace App\Models;

use App\Services\AuditLogService;
use App\Services\TreatmentCases\TreatmentFileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TreatmentDocument extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'treatment_case_id', 'title', 'description', 'file_path', 'original_filename',
        'mime_type', 'file_size', 'document_type', 'sort_order', 'is_active',
        'is_public', 'public_approved',
    ];

    protected $hidden = ['file_path', 'original_filename', 'mime_type', 'file_size'];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'public_approved' => 'boolean',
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
        static::created(fn (TreatmentDocument $document) => app(AuditLogService::class)->record('treatment_document.created', $document));
        static::updated(function (TreatmentDocument $document): void {
            app(AuditLogService::class)->record('treatment_document.updated', $document);
            if ($document->wasChanged(['is_public', 'public_approved', 'is_active'])) {
                app(AuditLogService::class)->record('treatment_document.publication_changed', $document);
            }
        });
        static::creating(function (TreatmentDocument $document): void {
            $document->fillFileMetadata();
        });
        static::updating(function (TreatmentDocument $document): void {
            if ($document->isDirty('file_path')) {
                $document->fillFileMetadata();
            }
        });
        static::updated(function (TreatmentDocument $document): void {
            if (array_key_exists('file_path', $document->getPrevious())) {
                app(TreatmentFileService::class)->deletePrivateAfterCommit($document->getPrevious()['file_path']);
            }
        });
        static::deleted(fn (TreatmentDocument $document) => app(AuditLogService::class)->record('treatment_document.deleted', $document));
        static::forceDeleted(function (TreatmentDocument $document): void {
            app(TreatmentFileService::class)->deletePrivateAfterCommit($document->file_path);
            app(AuditLogService::class)->record('treatment_document.force_deleted', $document);
        });
    }

    protected function fillFileMetadata(): void
    {
        if (! filled($this->file_path) || ! Storage::disk('local')->exists($this->file_path)) {
            return;
        }

        $mime = Storage::disk('local')->mimeType($this->file_path);
        $allowed = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
        if (! in_array($mime, $allowed, true)) {
            throw ValidationException::withMessages([
                'file_path' => 'Only PDF and approved office document files are accepted.',
            ]);
        }

        $this->mime_type = $mime;
        $this->file_size = Storage::disk('local')->size($this->file_path);
        if ($this->file_size > 25 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'file_path' => 'Treatment documents must not exceed 25 MB.',
            ]);
        }
        $this->original_filename = $this->original_filename ?: basename($this->file_path);
    }

    public function forceDelete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::forceDelete());
    }
}
