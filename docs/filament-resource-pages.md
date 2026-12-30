# Filament resource page behavior

All resource create and edit pages redirect to their resource's list after a successful save.

For new resources, extend the shared page classes instead of Filament's page classes directly:

```php
use App\Filament\Resources\Pages\ResourceCreateRecord;

class CreateExample extends ResourceCreateRecord
{
    protected static string $resource = ExampleResource::class;
}
```

```php
use App\Filament\Resources\Pages\ResourceEditRecord;

class EditExample extends ResourceEditRecord
{
    protected static string $resource = ExampleResource::class;
}
```

These base pages apply the resource-list redirect centrally. A feature test checks that every resource create/edit page follows this convention.

## Listing actions

Doctors, patients, treatment cases, section entries, photo albums, and videos can be cloned from their listing tables. Cloning creates fresh database IDs and generated record codes, and model hooks assign unique slugs where applicable. Uploaded files and child gallery/treatment media are copied so the original and clone can be edited or deleted independently.

Clones of doctors and patients start inactive, and doctor public approvals are cleared. Treatment cases, section entries, albums, and videos start as drafts; treatment-case consent and publication approvals and child-file public approvals are cleared so a clone cannot become public without review.
