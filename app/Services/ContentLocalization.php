<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class ContentLocalization
{
    public static function value(?array $translations, string $language): array
    {
        $translations = $translations ?? [];
        $value = self::fallback($translations, $language);

        return [
            'value' => $value,
            'translations' => $translations,
        ];
    }

    public static function fallback(?array $translations, string $language): ?string
    {
        $translations = $translations ?? [];
        foreach ([$language, 'en', 'bn', 'ar'] as $locale) {
            if (filled($translations[$locale] ?? null)) {
                return (string) $translations[$locale];
            }
        }
        foreach ($translations as $translation) {
            if (filled($translation)) {
                return (string) $translation;
            }
        }

        return null;
    }

    public static function imageUrl(?string $path): ?string
    {
        return filled($path) ? Storage::disk('public')->url($path) : null;
    }
}
