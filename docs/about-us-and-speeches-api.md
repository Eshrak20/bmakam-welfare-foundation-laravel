# About Us and Leadership Speeches API

## Public endpoints

- `GET /api/v1/about-us?lang=en|bn|ar`
- `GET /api/v1/speeches?lang=en|bn|ar&speaker_type=chairman|president&sort=sort_order|latest|oldest&per_page=12&page=1`
- `GET /api/v1/speeches/{id}?lang=en|bn|ar`

Public endpoints return only published, scheduled-available content. Language fallback is requested language, English, then the first available translation. Image fields are absolute URLs on the Laravel public disk.

Example:

```bash
curl -H "Accept: application/json" \
  "http://localhost:8000/api/v1/speeches?lang=bn&speaker_type=chairman"
```

## Protected admin endpoints

All routes require `Authorization: Bearer <Sanctum token>` and are protected by Laravel policies.

- `GET|POST /api/v1/admin/about-us`
- `GET|PUT|DELETE /api/v1/admin/about-us/{id}`
- `POST /api/v1/admin/about-us/{id}/publish`
- `POST /api/v1/admin/about-us/{id}/unpublish`
- `POST|PUT|DELETE /api/v1/admin/about-us/{id}/values/{valueId}`
- `POST|PUT|DELETE /api/v1/admin/about-us/{id}/statistics/{statisticId}`
- `POST|PUT|DELETE /api/v1/admin/about-us/{id}/images/{imageId}`
- `GET|POST /api/v1/admin/speeches`
- `GET|PUT|DELETE /api/v1/admin/speeches/{id}`
- `POST /api/v1/admin/speeches/{id}/publish`
- `POST /api/v1/admin/speeches/{id}/unpublish`
- `PATCH /api/v1/admin/speeches/reorder`

The nested value/statistic/image `POST` routes use the collection path ending in `/values`, `/statistics`, or `/images`.

JSON example:

```bash
curl -X POST \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  http://localhost:8000/api/v1/admin/speeches \
  -d '{
    "speaker_type":"chairman",
    "speaker_name":{"en":"Name","bn":"নাম","ar":"الاسم"},
    "designation":{"en":"Chairman","bn":"চেয়ারম্যান","ar":"الرئيس"},
    "title":{"en":"Speech title","bn":"বক্তৃতার শিরোনাম","ar":"عنوان الخطاب"},
    "description":{"en":"Short description"},
    "speech_content":{"en":"<p>Full speech</p>","ar":"<p>النص الكامل</p>"},
    "is_published":false
  }'
```

Multipart image example:

```bash
curl -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -F "speaker_type=chairman" \
  -F "speaker_name[en]=Chairman Name" \
  -F "designation[en]=Chairman" \
  -F "title[en]=Speech Title" \
  -F "description[en]=Short description" \
  -F "speech_content[en]=<p>Speech content</p>" \
  -F "is_published=1" \
  -F "speaker_image=@speaker.webp;type=image/webp" \
  http://localhost:8000/api/v1/admin/speeches
```

Validation failures use HTTP 422 and:

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "title.en": ["The title.en field is required."]
  }
}
```

Unauthorized requests return 401. Forbidden policy failures return 403. Missing records return 404.
