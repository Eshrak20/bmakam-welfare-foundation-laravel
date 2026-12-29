<?php

namespace App\Support\Sections;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SectionSlugGenerator
{
    public function generate(string $value): string
    {
        return Str::slug($value) ?: 'section';
    }

    public function uniqueForSection(
        Builder $query,
        string $value,
        ?int $ignoreId = null,
    ): string {
        $slug = $this->generate($value);
        $original = $slug;
        $suffix = 2;

        while ($query->clone()
            ->withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query, int $id): Builder => $query->whereKeyNot($id))
            ->exists()) {
            $slug = "{$original}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
