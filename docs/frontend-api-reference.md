c# Frontend API Reference

This reference covers the dynamic Sections API and the public Doctor and Treatment Case APIs
added for the foundation website. It describes the current Laravel route and resource behavior.
Use returned image/download URLs as-is; do not construct storage URLs or infer private fields.

## Base URL and request conventions

All endpoints below are relative to:

```text
{API_ORIGIN}/api/v1
```

Examples use `https://api.example.org` as a placeholder. Replace it with the deployed API origin.
Public GET endpoints require no authentication. Send `Accept: application/json`; encode query
parameters using the HTTP client rather than concatenating unescaped values.

Laravel validation errors use HTTP `422` and a JSON body with `message` and `errors`. A missing
or no-longer-public resource returns `404`. The single-resource responses use:

```json
{
  "success": true,
  "message": "Resource retrieved successfully",
  "data": {}
}
```

Paginated Section and Treatment Case responses also include `meta` and `links`. Doctor lists
include `meta`, but currently do not return `links`.

## Dynamic sections

Content languages are `en`, `bn`, and `ar`; default is `en`. The API returns the selected
localized value and, where specified, the available translations. When a requested translation
is missing, the backend falls back to English.

### List sections

```http
GET /api/v1/sections?lang=bn&homepage=true&page=1&per_page=12
```

Parameters:

| Name | Values | Default / behavior |
|---|---|---|
| `lang` | `en`, `bn`, `ar` | `en` |
| `search` | Text, max 255 characters | Searches section titles in all languages and slug |
| `homepage` | Boolean | `true` limits to sections shown on the homepage; `false` currently does not add a filter |
| `page` | Integer >= 1 | Laravel paginator page |
| `per_page` | Integer 1-48 | `12` |

`data[]` section fields:

```json
{
  "id": 4,
  "slug": "our-programs",
  "title": "Our Programs",
  "description": "Foundation programs",
  "image": "https://api.example.org/storage/media/sections/programs.jpg",
  "sort_order": 2,
  "show_on_home": true,
  "entries_count": 8,
  "translations": {
    "title": {"en": "Our Programs", "bn": "আমাদের কার্যক্রম", "ar": null},
    "description": {"en": "Foundation programs", "bn": null, "ar": null}
  }
}
```

### Get a section

```http
GET /api/v1/sections/{slug}?lang=en
```

Returns the same section object as the list in `data`. Only active sections are available.

### List entries in a section

```http
GET /api/v1/sections/{slug}/entries?lang=en&page=1&per_page=12&sort=latest
```

Parameters:

| Name | Values | Default / behavior |
|---|---|---|
| `lang` | `en`, `bn`, `ar` | `en` |
| `page` | Integer >= 1 | `1` |
| `per_page` | Integer 1-48 | `12` |
| `search` | Text, max 255 characters | Searches title in all languages and slug |
| `media_category_id` | Integer >= 1 | Exact category filter |
| `featured` | Boolean | If supplied, filters to that featured value |
| `sort` | `sort_order`, `latest`, `oldest` | `sort_order` |
| `direction` | `asc`, `desc` | `asc`; applies to `sort_order` |

`latest` and `oldest` sort by creation time; `direction` does not override those two modes.
Only published and active entries in an active section are returned.

Each entry includes:

- `id`, `slug`, `status`, `is_featured`, `show_on_home`, and `sort_order`
- `title`, `short_description`, `description`, `seo.title`, and `seo.description`, each shaped
  as `{ "value": "...", "translations": { "en": "...", "bn": "...", "ar": "..." } }`
- `cover_image`: URL or `null`
- `media_category`: localized category object or `null`
- `gallery`: `null` in entry-list results; an array in an entry-detail result

Gallery item fields: `id`, `image` (URL), localized `caption` and `description`, and `sort_order`.
Inactive gallery images are excluded.

### Get an entry

```http
GET /api/v1/sections/{sectionSlug}/{entrySlug}?lang=bn
```

Returns one entry in `data`, including its active ordered gallery. The entry must be published
and active. Draft, archived, inactive, deleted, and unknown entries return `404`.

## Public doctors

Only active doctors whose public profile has been approved are listed or returned. Use
`doctor_id` (the public doctor code, such as `DOC-...`) for the detail and image routes.

### List doctors

```http
GET /api/v1/doctors?page=1&per_page=12&search=medicine&specialty=Medicine
```

Parameters: `page` (integer >= 1), `per_page` (1-48, default `12`), `search` (max 255; matches
name, specialty, or qualifications), and `specialty` (substring match).

Doctor fields in `data[]`:

```json
{
  "doctor_id": "DOC-000001",
  "name": "Public Doctor",
  "qualifications": "MBBS",
  "specialty": "<p>Medicine</p>",
  "designation": "<p>Consultant</p>",
  "professional_biography": "Professional biography",
  "official_phone": null,
  "official_email": null,
  "chamber_address": null,
  "workplace": "Foundation clinic",
  "profile_image": "https://api.example.org/api/v1/doctors/DOC-000001/image"
}
```

`specialty` and `designation` are rich-text fields and may contain HTML. Sanitize HTML before
rendering these values in the frontend.

The official contact fields are `null` unless public-contact approval is also enabled. Personal
phone/email/address, registration number, and internal notes are never part of public resources.

### Get a doctor and profile image

```http
GET /api/v1/doctors/{doctorCode}
GET /api/v1/doctors/{doctorCode}/image
```

The profile image route returns an image response, not JSON. A doctor without an approved profile,
or without an available image, returns `404` for the relevant request.

## Public treatment cases

A case is available only when it is published, active, approved for publication, has recorded
current consent, has a publication date that is not in the future, and has an active patient and
doctor. Revoking consent or removing publication approval makes the case and its PDF unavailable.

### List cases

```http
GET /api/v1/treatment-cases?page=1&per_page=12&search=outreach&featured=true&sort=latest&disease_type_id=4
```

Parameters: `page` (integer >= 1), `per_page` (1-48, default `12`), `search` (max 255; matches
title, short description, or case code), `featured` (boolean), `sort` (`sort_order`, `latest`,
`oldest`), `direction` (`asc`, `desc`; affects `sort_order`), and `doctor_id` (integer).
`disease_type_id` (active disease type ID) filters to cases whose patient has that type and
whose disease disclosure was explicitly approved for that case.

Use `GET /api/v1/disease-types` to populate a public disease filter. It returns only active types
currently disclosed by at least one publicly visible, explicitly approved case. The case response
includes `patient.disease_types` as an array; it is empty unless disclosure approval is enabled
for that case. The filter response uses `{id, slug, name, name_bn, name_ar, is_active}`. Consent
revocation automatically removes that approval.

```http
GET /api/v1/disease-types
```

**Doctor-filter caveat:** `doctor_id` currently expects the internal numeric database ID, while
the public Doctors API exposes a doctor code string. The public API currently provides no way
to map that code to the numeric filter value. Do not rely on this filter in the public frontend
until the API adds a public-code filter or another supported mapping.

The case list uses the public case shape below. `documents` is empty in list results; request
the case detail to receive its individually approved documents.

### Get a case

```http
GET /api/v1/treatment-cases/{slug}
```

`data` includes:

```json
{
  "case_id": "TC-000001",
  "refer_id": 123,
  "title": "Treatment case study",
  "slug": "treatment-case-study",
  "short_description": "Short public summary",
  "description": "Public case description",
  "diagnosis": "Approved public diagnosis",
  "treatment_details": "Approved public treatment details",
  "procedures_performed": "Approved public procedures",
  "treatment_outcome": "Approved public outcome",
  "treatment_start_date": "2026-01-15",
  "treatment_end_date": null,
  "patient": {
    "display_name": "Anonymous Patient",
    "age": null,
    "gender": null,
    "disease_types": []
  },
  "doctors": [],
  "images": [],
  "documents": [],
  "pdf": {
    "available": false,
    "download_url": null
  },
  "published_at": "2026-02-01T10:00:00+00:00",
  "is_featured": false,
  "seo": {"title": null, "description": null}
}
```

Patient display name defaults to `Anonymous Patient`. Alias/name, age, and gender are included
only when their respective publication approvals allow them. Do not derive or request private
patient fields. Disease types are returned only after the separate case-level public disease
disclosure approval. `refer_id` is the numeric ID of the human Refer Name linked to the case, or
`null` when no human referrer is linked. This response does not include social-media referral
data or the referrer's name or contact details.

Each doctor object includes `doctor_id` (public doctor code), `name`, `qualifications`,
`specialty`, `designation`, `professional_biography`, `official_phone`, `official_email`,
`chamber_address`, `workplace`, `profile_image`, and `role`. Official contact fields are `null`
unless approved for publication.

Each image object includes `id`, `url`, `caption`, `description`, `type`, and `sort_order`.
Each document object includes `id`, `title`, `description`, `type`, and `download_url`.
Only active, individually approved, public files are returned.

### Download generated PDF, image, or supporting document

```http
GET /api/v1/treatment-cases/{slug}/pdf
GET /api/v1/treatment-images/{imageId}
GET /api/v1/treatment-documents/{documentId}
```

These return file responses. The PDF route returns `404` when no current generated PDF exists,
the PDF is outdated, or the case is no longer public. Public image/document routes re-check the
case and each file's approval on every request. Supporting documents are separate downloads and
are never included in the generated case PDF.

In the UI, show a PDF download control only when `pdf.available` is `true`; use the returned
`pdf.download_url` rather than constructing one. Treat `404` as unavailable (including after a
user opened a page and consent/publication was later revoked).

## Protected administrative read APIs

These endpoints contain confidential patient/medical information and are **not for the public
website**. They require Sanctum authentication and endpoint-specific permission/policy
authorization:

- `GET /api/v1/admin/patients` (`search`, `status=active|inactive`, `per_page` 1-100)
- `GET /api/v1/admin/patients/{id}`
- `GET /api/v1/admin/patients/{id}/treatment-cases`
- `POST /api/v1/admin/patients`
- `PUT|PATCH /api/v1/admin/patients/{id}`
- `GET /api/v1/admin/doctors` (`search`, substring `specialty`, `status`, `per_page` 1-100)
- `GET /api/v1/admin/doctors/{id}`
- `GET /api/v1/admin/doctors/{id}/patients`
- `GET /api/v1/admin/doctors/{id}/treatment-cases`
- `GET /api/v1/admin/disease-types` (`status=active|inactive`)
- `GET /api/v1/admin/treatment-cases` (`search`, `status`, `patient_id`, `doctor_id`, `disease_type_id`, `per_page` 1-100)
- `GET /api/v1/admin/treatment-cases/{id}`
- `GET /api/v1/admin/treatment-cases/{id}/pdf`
- `GET /api/v1/admin/treatment-documents/{id}` (authorized private download)

Patient list and detail responses include a private `disease_types` array. Patient create/update
requests may include `disease_type_ids: [1, 2]`; IDs must exist and be active unless the disease
type is already assigned to that patient. The patient list is scoped to the authenticated user's
authorized patients. Admin treatment-case responses include the patient's disease types, and
their list accepts `disease_type_id` to filter assigned cases. Disease type names in public
case responses remain approval-gated.

Doctor and treatment-case records remain read-only through the API; their creation and editing
are through Filament. Do not put Sanctum tokens or private medical responses in public Redux state,
browser storage, analytics, or logs.

## Frontend integration checklist

- Read the actual resource shape; use the examples above as field guides, not as permission to
  invent missing values.
- Keep server pagination state from `meta`; preserve filters when moving pages.
- Render localized `value` fields for section entries and use `translations` only for language
  switching/fallback display.
- Use server-provided media URLs; handle null image, document, profile-image, and PDF values.
- Never infer public visibility from a status label alone; the endpoint response is authoritative,
  and file routes may return `404` after consent or approval changes.
- Keep patient and administrative data out of public pages and client-side analytics.
