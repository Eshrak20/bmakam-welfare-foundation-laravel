<?php

namespace App\Services\TreatmentCases;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class TreatmentIdentifierService
{
    public function uniqueCode(Builder $query, string $prefix, string $column): string
    {
        do {
            $code = $prefix.'-'.now()->format('ym').'-'.Str::upper(Str::random(8));
        } while ($query->where($column, $code)->exists());

        return $code;
    }

    public function uniqueSlug(Builder $query, string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'treatment-case';
        $slug = $base;
        $suffix = 2;

        while ($query->clone()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $builder, int $id) => $builder->whereKeyNot($id))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
