<?php

namespace App\Models;

use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use LogicException;

class DiseaseType extends Model
{
    protected $fillable = [
        'name_en',
        'name_bn',
        'name_ar',
        'slug',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function patients(): BelongsToMany
    {
        return $this->belongsToMany(Patient::class, 'disease_type_patient')
            ->using(DiseaseTypePatient::class)
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name_en');
    }

    protected static function booted(): void
    {
        static::creating(function (DiseaseType $diseaseType): void {
            $diseaseType->slug = static::uniqueSlug(
                filled($diseaseType->slug) ? $diseaseType->slug : $diseaseType->name_en,
            );
        });

        static::updating(function (DiseaseType $diseaseType): void {
            if ($diseaseType->isDirty('slug') && filled($diseaseType->slug)) {
                $diseaseType->slug = static::uniqueSlug($diseaseType->slug, $diseaseType->getKey());
            }
        });

        static::deleting(function (DiseaseType $diseaseType): void {
            if ($diseaseType->patients()->exists()) {
                throw new LogicException('A disease type assigned to patients cannot be deleted. Deactivate it instead.');
            }
        });

        static::created(fn (DiseaseType $diseaseType) => app(AuditLogService::class)->record('disease_type.created', $diseaseType));
        static::updated(function (DiseaseType $diseaseType): void {
            app(AuditLogService::class)->record('disease_type.updated', $diseaseType);

            if ($diseaseType->wasChanged('is_active')) {
                app(AuditLogService::class)->record('disease_type.status_changed', $diseaseType);
            }
        });
        static::deleted(fn (DiseaseType $diseaseType) => app(AuditLogService::class)->record('disease_type.deleted', $diseaseType));
    }

    public static function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $slug = Str::slug($value) ?: 'disease-type';
        $original = $slug;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query, $id) => $query->whereKeyNot($id))
            ->exists()) {
            $slug = "{$original}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
