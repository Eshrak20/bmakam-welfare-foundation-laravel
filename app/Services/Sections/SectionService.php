<?php

namespace App\Services\Sections;

use App\Models\Section;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class SectionService
{
    public function publicSections(array $filters = []): LengthAwarePaginator
    {
        $query = Section::query()->active()->withCount([
            'entries as entries_count' => fn (Builder $query) => $query->published()->active(),
        ]);

        if (! empty($filters['homepage'])) {
            $query->visibleOnHome();
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search): void {
                $query->where('title_en', 'like', "%{$search}%")
                    ->orWhere('title_bn', 'like', "%{$search}%")
                    ->orWhere('title_ar', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $query->orderBy('sort_order')->orderBy('title_en');

        return $query->paginate((int) ($filters['per_page'] ?? 12))->withQueryString();
    }

    public function publicSection(string $slug): Section
    {
        return Section::query()
            ->active()
            ->where('slug', $slug)
            ->withCount([
                'entries as entries_count' => fn (Builder $query) => $query->published()->active(),
            ])
            ->firstOrFail();
    }

    public function delete(Section $section): void
    {
        if ($section->entries()->exists()) {
            throw new InvalidArgumentException(
                'This section has entries. Reassign or delete all entries before deleting the section.',
            );
        }

        $section->delete();
    }
}
