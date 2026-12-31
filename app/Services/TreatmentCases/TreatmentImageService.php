<?php

namespace App\Services\TreatmentCases;

use App\Models\TreatmentCase;
use App\Models\TreatmentImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TreatmentImageService
{
    public function extractFormState(array &$data): array
    {
        $files = $data['image_files'] ?? [];
        $metadata = [
            'image_type' => $data['image_type'] ?? 'other',
            'caption' => $data['caption'] ?? null,
            'description' => $data['image_description'] ?? null,
            'is_active' => $data['images_are_active'] ?? true,
            'is_public' => $data['images_are_public'] ?? false,
            'public_approved' => $data['images_are_public_approved'] ?? false,
        ];

        unset(
            $data['image_files'],
            $data['image_type'],
            $data['caption'],
            $data['image_description'],
            $data['images_are_active'],
            $data['images_are_public'],
            $data['images_are_public_approved'],
        );

        return [$files, $metadata];
    }

    public function synchronize(TreatmentCase $case, array $files, array $metadata): void
    {
        foreach ($files as $file) {
            if (! \is_string($file)
                || ! str_starts_with($file, 'treatment-cases/images/')
                || ! Storage::disk('local')->exists($file)) {
                throw ValidationException::withMessages([
                    'image_files' => 'One or more treatment images are invalid or unavailable.',
                ]);
            }
        }

        if (\count($files) > 30 || \count($files) !== \count(\array_unique($files))) {
            throw ValidationException::withMessages([
                'image_files' => 'Upload no more than 30 distinct treatment images.',
            ]);
        }

        if (! \in_array($metadata['image_type'] ?? null, ['before', 'during', 'after', 'other'], true)) {
            throw ValidationException::withMessages([
                'image_type' => 'Select a valid treatment image type.',
            ]);
        }

        $remainingImages = $case->images()->get()->keyBy('file_path');

        foreach (array_values($files) as $sortOrder => $file) {
            $image = $remainingImages->pull($file);
            $image ??= new TreatmentImage();

            $image->fill([
                ...$metadata,
                'file_path' => $file,
                'sort_order' => $sortOrder,
            ]);
            $case->images()->save($image);
        }

        $hasRemovedImages = $remainingImages->isNotEmpty();
        foreach ($remainingImages as $image) {
            $image->delete();
        }

        if ($hasRemovedImages) {
            $case->newQuery()->whereKey($case->getKey())
                ->whereNotNull('generated_pdf_path')
                ->update(['pdf_outdated_at' => now()]);
        }
    }
}
