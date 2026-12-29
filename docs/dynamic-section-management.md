# Dynamic Section Management

## Database structure

The system uses three normalized tables:

- `sections`
- `section_entries`
- `section_images`

`section_entries.section_id` references `sections`.
`section_entries.media_category_id` references the existing `media_categories` table.
`section_images.section_entry_id` references `section_entries`.

Sections and entries are soft-deleted. Section deletion is restricted when entries exist.
Media category deletion is restricted while referenced by section entries.

Entry slugs are unique only within their parent section. Section slugs are globally unique.

## Relationships

- `Section::entries()` - has many entries.
- `SectionEntry::section()` - belongs to a section.
- `SectionEntry::mediaCategory()` - belongs to an existing media category.
- `SectionEntry::images()` - has many gallery images.
- `SectionImage::sectionEntry()` - belongs to an entry.
- `MediaCategory::sectionEntries()` - has many section entries.

## Filament administration

The following Filament resources are available:

- `SectionResource` - creates and manages dynamic section groups.
- `SectionEntryResource` - creates and manages entries, covers, multilingual content, SEO, publishing, and galleries.

Both resources use separate schema and table classes. Section and entry ordering are independent.
Gallery images are managed through a relationship repeater with drag ordering and individual active controls.

## Publishing and visibility

The following fields are independent:

- `status`: `draft`, `published`, or `archived`.
- `is_active`: enables or disables public availability.
- `show_on_home`: controls homepage inclusion.
- `is_featured`: identifies featured entries.
- `sort_order`: controls display position.

A public entry must be published and active. Draft, archived, inactive, and soft-deleted entries are excluded.
Gallery images must be active and belong to a publicly visible entry.

## Public API

All endpoints are under `/api/v1`.

### List sections

`GET /api/v1/sections`

Parameters:

- `lang=en|bn|ar`
- `search`
- `homepage=true|false`
- `per_page=1..48`
- `page`

### Get section

`GET /api/v1/sections/{slug}`

### List entries

`GET /api/v1/sections/{slug}/entries`

Parameters:

- `lang=en|bn|ar`
- `search`
- `media_category_id`
- `featured=true|false`
- `sort=sort_order|latest|oldest`
- `direction=asc|desc`
- `per_page=1..48`
- `page`

### Get entry

`GET /api/v1/sections/{section_slug}/{entry_slug}`

Parameters:

- `lang=en|bn|ar`

## Multilingual fallback

The existing `ContentLocalization` service is reused.
When the requested `bn` or `ar` value is missing, the API falls back to English.
The API includes the fallback value and the available translations.

## Media storage

Files use the `public` disk:

- Section covers: `media/sections`
- Entry covers: `media/section-entries/covers`
- Entry gallery: `media/section-entries/gallery`

Cover and gallery uploads are separate. Gallery image replacement, section image replacement, and cover replacement clean up obsolete files after the database transaction commits.
Soft-deleting an entry or section preserves media. Force deletion removes the entry's cover and gallery files.
