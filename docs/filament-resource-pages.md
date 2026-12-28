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
