<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\ResourceCreateRecord;
use App\Filament\Resources\Pages\ResourceEditRecord;
use Tests\TestCase;

class FilamentResourcePageRedirectTest extends TestCase
{
    public function test_resource_create_and_edit_pages_use_shared_redirect_bases(): void
    {
        $directory = new \RecursiveDirectoryIterator(
            app_path('Filament/Resources'),
            \FilesystemIterator::SKIP_DOTS,
        );
        $files = new \RecursiveIteratorIterator($directory);

        foreach ($files as $file) {
            if (! preg_match('/\/Pages\/(Create|Edit)[^\/]+\.php$/', $file->getPathname())) {
                continue;
            }

            $relativePath = substr($file->getPathname(), strlen(app_path()) + 1);
            $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], $relativePath);
            self::assertTrue(class_exists($class), "Unable to load {$class}.");

            $expectedBase = str_contains(class_basename($class), 'Create')
                ? ResourceCreateRecord::class
                : ResourceEditRecord::class;

            self::assertTrue(
                is_subclass_of($class, $expectedBase),
                "{$class} must extend {$expectedBase} to redirect to its resource list after save.",
            );
        }
    }
}
