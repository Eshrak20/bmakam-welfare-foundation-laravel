<?php

namespace App\Services\Sections;

use App\Models\Section;
use App\Models\SectionEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SectionEntryService
{
    public function publicEntries(Section $section, array $filters = []): LengthAwarePaginator
    {
        $query = SectionEntry::query()
            ->published()
            ->active()
            ->where('section_id', $section->id)
            ->with(['mediaCategory:id,name_en,name_bn,name_ar,slug,image']);

        if (! empty($filters['media_category_id'])) {
            $query->where('media_category_id', (int) $filters['media_category_id']);
        }
        if (array_key_exists('featured', $filters) && $filters['featured'] !== null) {
            $filters['featured'] ? $query->featured() : $query->where('is_featured', false);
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

        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $sort = $filters['sort'] ?? 'sort_order';
        $query->orderBy($sort === 'latest' ? 'created_at' : ($sort === 'oldest' ? 'created_at' : 'sort_order'), $sort === 'latest' ? 'desc' : ($sort === 'oldest' ? 'asc' : $direction))
            ->orderBy('id');

        return $query->paginate((int) ($filters['per_page'] ?? 12))->withQueryString();
    }

    public function publicEntry(Section $section, string $entrySlug): SectionEntry
    {
        return SectionEntry::query()
            ->published()
            ->active()
            ->where('section_id', $section->id)
            ->where('slug', $entrySlug)
            ->with([
                'mediaCategory:id,name_en,name_bn,name_ar,slug,image',
                'images' => fn ($query) => $query->active()->orderBy('sort_order')->orderBy('id'),
            ])
            ->firstOrFail();
    }
}
