# Bmakam Welfare Foundation backend

Laravel 13 + Filament 5 + MySQL backend for the existing React donation and contact forms.

## Repository note

The supplied workspace contained no React source files or Laravel application when implementation began, so there was no existing frontend to alter or inspect. The backend accepts the exact requested donation fields (`donor_name`, `email`, `phone`, `amount`, `payment_method`, `transaction_id`, `message`) and contact fields (`name`, `email`, `phone`, `subject`, `message`). The frontend integration helper is in [`frontend-integration/donationApi.js`](frontend-integration/donationApi.js).

## Requirements

- PHP 8.3 or newer
- Composer 2
- MySQL 8.0+ (MySQL 5.7-compatible types are also used)
- Node 20+ only if building the React application

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

If dependency installation is unavailable from Packagist, rerun `composer install` when network access is restored; `vendor/` is intentionally not committed.

Filament 5 is included in `composer.json`; if adding it to a fresh Laravel install, use `composer require filament/filament:"^5.0"` and `php artisan filament:install --panels`.

Configure `DB_*`, `FRONTEND_URL`, `FRONTEND_PRODUCTION_URL`, `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` in `.env`. Never commit `.env` or a real admin password.

```bash
php artisan migrate
php artisan db:seed --class=AdminUserSeeder
php artisan serve
```

Admin panel: `http://localhost:8000/admin`. Filament protects it with login and the `User::canAccessPanel` authorization hook.

## API

Both public endpoints are rate limited to 10 requests per minute per client and return JSON.

### POST `/api/donations`

```json
{"phone":"01700000000","amount":1000,"category":"Zakat","payment_method":"bank","donor_name":"A Donor","email":"donor@example.com","transaction_id":"TX-123","message":"Optional note"}
```

`donor_name`, `email`, `transaction_id`, and `message` are optional. `phone`, `amount`, `category`, and `payment_method` are required.

Successful creation returns HTTP `201`:

```json
{"success":true,"message":"Donation submitted successfully","data":{"id":1}}
```

New donations are `pending`; the admin may mark them `verified` or `rejected`. This application does not process payments and never accepts card numbers, CVV, PINs, or other sensitive payment data.

### POST `/api/contact-messages`

```json
{"name":"Visitor","email":"visitor@example.com","phone":"01700000000","subject":"Question","message":"Hello"}
```

Successful creation returns HTTP `201` with the same envelope and message `Contact message submitted successfully`. New messages are `unread`; admins can mark them `read` or `replied`.

Validation failures return HTTP `422` with Laravel's `message` and `errors` JSON fields. The application uses Eloquent mass-assignment protection, Form Requests, escaped Filament output, CSRF-protected admin forms, and hashed passwords. Unexpected errors should be logged server-side; keep `APP_DEBUG=false` in production.

## React connection

Copy [`.env.frontend.example`](.env.frontend.example) to the React project as `.env`, set `VITE_API_BASE_URL`, then use `submitDonation` and `submitContactMessage` from [`frontend-integration/donationApi.js`](frontend-integration/donationApi.js). Keep the current JSX and Redux UI; map its existing form state to the documented payload keys, show `loading` while awaiting the promise, render `error.validation[field]` beside fields, show the returned `message`, and reset fields after success.

## Tests

```bash
php artisan test
```

The test suite covers API success/validation, admin authentication, and model CRUD. Tests require installed Composer dependencies and a configured test database (SQLite in-memory may be selected with `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`).

## Production checklist

Use HTTPS, a strong generated `APP_KEY`, private database credentials, a dedicated least-privilege MySQL user, `APP_DEBUG=false`, restricted CORS origins, secure session/cookie settings, backups, monitoring, queue workers where needed, and a secret manager for `ADMIN_PASSWORD`. Do not log request bodies containing payment-related data.

### Scheduler and queue on shared hosting

There are currently no scheduled application tasks. The mail notifications in this project are sent synchronously, and `QUEUE_CONNECTION` defaults to `sync`, so no queue worker or queue-table migration is currently required. Do not switch to the database queue without adding and running Laravel's queue-table migrations and arranging a queue processor.

When scheduled tasks are added, configure one StackCP cron entry to run `php artisan schedule:run` from the Laravel project root every minute (`* * * * *`). This invokes Laravel's scheduler; it does not create or activate a StackCP cron entry by itself. Use task-level overlap prevention for any future long-running scheduled event.

### Public media storage

Keep `storage/app/public` on persistent production storage and ensure uploaded files are present there after deployment. Create Laravel's public symlink once on each server/release as required by the deployment layout:

```bash
php artisan storage:link
```

Verify that `public/storage` points to `storage/app/public` and that the web-server user can read both the directory and uploaded files. Media URLs use `/storage/...`.

Uploaded category covers, album photographs, album covers, and video files are organized under `media/{category-slug}/...`. Album photographs use filenames such as `{album-slug}-media-001.jpg`; thumbnails and custom covers are stored in their own subdirectories. Removing a photograph from an album permanently removes its file and empty album directories. Soft-deleting an album preserves its media for restoration; permanently deleting it cleans up the files.

### Filament create-page redirects

Resource create pages should extend `App\Filament\Resources\Pages\ResourceCreateRecord` instead of Filament's `CreateRecord` directly. This shared base redirects successful creation to the current resource's list page.
# bmakam-welfare-foundation-laravel
