<?php

namespace App\Services\TreatmentCases;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Models\TreatmentImage;

class TreatmentFileService
{
    public function storePrivate(string $directory, $uploadedFile): string
    {
        $path = $uploadedFile->storeAs(
            $directory,
            Str::uuid().'.'.$uploadedFile->guessExtension(),
            'local',
        );

        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('Unable to store the uploaded treatment file.');
        }

        return $path;
    }

    public function deletePrivateAfterCommit(?string $path): void
    {
        if (! filled($path) || str_starts_with($path, '/') || in_array('..', explode('/', $path), true)) {
            if (filled($path)) {
                throw new InvalidArgumentException('Invalid private file path.');
            }

            return;
        }

        DB::afterCommit(function () use ($path): void {
            $referenced = Patient::withTrashed()->where('photograph_path', $path)->exists()
                || Doctor::withTrashed()->where('profile_image_path', $path)->exists()
                || TreatmentCase::withTrashed()->where(fn ($query) => $query
                    ->where('generated_pdf_path', $path)->orWhere('consent_document_path', $path))->exists()
                || TreatmentImage::withTrashed()->where('file_path', $path)->exists()
                || TreatmentDocument::withTrashed()->where('file_path', $path)->exists();

            if ($referenced) {
                return;
            }

            if (Storage::disk('local')->exists($path) && ! Storage::disk('local')->delete($path)) {
                throw new \RuntimeException("Unable to delete private treatment file: {$path}");
            }
        });
    }
}
