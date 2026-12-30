<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\MediaAlbum;
use App\Models\MediaVideo;
use App\Models\Patient;
use App\Models\SectionEntry;
use App\Models\TreatmentCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class RecordCloneService
{
    public function duplicate(Model $record): Model
    {
        $copiedFiles = [];

        try {
            return DB::transaction(function () use ($record, &$copiedFiles): Model {
                return match (true) {
                    $record instanceof Patient => $this->duplicatePatient($record, $copiedFiles),
                    $record instanceof Doctor => $this->duplicateDoctor($record, $copiedFiles),
                    $record instanceof TreatmentCase => $this->duplicateTreatmentCase($record, $copiedFiles),
                    $record instanceof SectionEntry => $this->duplicateSectionEntry($record, $copiedFiles),
                    $record instanceof MediaAlbum => $this->duplicateMediaAlbum($record, $copiedFiles),
                    $record instanceof MediaVideo => $this->duplicateMediaVideo($record, $copiedFiles),
                    default => throw new InvalidArgumentException('This record type cannot be cloned.'),
                };
            });
        } catch (Throwable $exception) {
            foreach ($copiedFiles as [$disk, $path]) {
                if (Storage::disk($disk)->exists($path) && ! Storage::disk($disk)->delete($path)) {
                    throw new RuntimeException("Unable to clean up cloned media file: {$path}", previous: $exception);
                }
            }

            throw $exception;
        }
    }

    private function duplicatePatient(Patient $patient, array &$copiedFiles): Patient
    {
        return $this->replicate($patient, ['patient_code'], ['is_active' => false], [
            'photograph_path' => 'local',
        ], $copiedFiles);
    }

    private function duplicateDoctor(Doctor $doctor, array &$copiedFiles): Doctor
    {
        return $this->replicate($doctor, ['doctor_code'], [
            'is_active' => false,
            'public_profile_approved' => false,
            'public_contact_approved' => false,
        ], [
            'profile_image_path' => 'local',
        ], $copiedFiles);
    }

    private function duplicateTreatmentCase(TreatmentCase $case, array &$copiedFiles): TreatmentCase
    {
        $replica = $this->replicate($case, [
            'case_code',
            'consent_document_path',
            'generated_pdf_path',
            'pdf_generated_at',
            'pdf_outdated_at',
            'publication_approved_at',
            'publication_approved_by',
            'published_at',
            'created_by',
            'updated_by',
        ], [
            'status' => 'draft',
            'is_featured' => false,
            'public_display_name' => null,
            'public_name_approved' => false,
            'publish_patient_age' => false,
            'publish_patient_gender' => false,
            'consent_status' => 'pending',
            'consent_at' => null,
            'consent_notes' => null,
            'publication_approved' => false,
        ], [], $copiedFiles);

        foreach ($case->doctors()->get() as $doctor) {
            $replica->doctors()->attach($doctor->getKey(), [
                'role' => $doctor->pivot->role,
                'sort_order' => $doctor->pivot->sort_order,
            ]);
        }

        foreach ($case->images()->get() as $image) {
            $imageReplica = $image->replicate(['treatment_case_id']);
            $imageReplica->file_path = $this->copyStoredFile($image->file_path, 'local', $copiedFiles);
            $imageReplica->is_public = false;
            $imageReplica->public_approved = false;
            $replica->images()->save($imageReplica);
        }

        foreach ($case->documents()->get() as $document) {
            $documentReplica = $document->replicate(['treatment_case_id']);
            $documentReplica->file_path = $this->copyStoredFile($document->file_path, 'local', $copiedFiles);
            $documentReplica->is_public = false;
            $documentReplica->public_approved = false;
            $replica->documents()->save($documentReplica);
        }

        return $replica;
    }

    private function duplicateSectionEntry(SectionEntry $entry, array &$copiedFiles): SectionEntry
    {
        $replica = $this->replicate($entry, [], [
            'status' => 'draft',
            'show_on_home' => false,
            'is_featured' => false,
        ], [
            'cover_image' => 'public',
        ], $copiedFiles);

        foreach ($entry->images()->get() as $image) {
            $imageReplica = $image->replicate(['section_entry_id']);
            $imageReplica->image = $this->copyStoredFile($image->image, 'public', $copiedFiles);
            $replica->images()->save($imageReplica);
        }

        return $replica;
    }

    private function duplicateMediaAlbum(MediaAlbum $album, array &$copiedFiles): MediaAlbum
    {
        $replica = $this->replicate($album, [], [
            'status' => 'draft',
            'is_featured' => false,
        ], [
            'cover_image' => 'public',
        ], $copiedFiles);

        foreach ($album->images()->get() as $image) {
            $imageReplica = $image->replicate(['album_id']);
            $imageReplica->image = $this->copyStoredFile($image->image, 'public', $copiedFiles);
            $imageReplica->thumbnail = $this->copyStoredFile($image->thumbnail, 'public', $copiedFiles);
            $replica->images()->save($imageReplica);
        }

        return $replica;
    }

    private function duplicateMediaVideo(MediaVideo $video, array &$copiedFiles): MediaVideo
    {
        return $this->replicate($video, [], [
            'status' => 'draft',
            'is_featured' => false,
        ], [
            'video_path' => 'public',
            'thumbnail' => 'public',
        ], $copiedFiles);
    }

    /**
     * @template TRecord of Model
     *
     * @param  TRecord  $record
     * @return TRecord
     */
    private function replicate(
        Model $record,
        array $excluded,
        array $attributes,
        array $fileFields,
        array &$copiedFiles,
    ): Model {
        $replica = $record->replicate([...$excluded, 'deleted_at']);

        foreach ($fileFields as $field => $disk) {
            $replica->setAttribute(
                $field,
                $this->copyStoredFile($record->getAttribute($field), $disk, $copiedFiles),
            );
        }

        $replica->forceFill($attributes);
        $replica->saveOrFail();

        return $replica;
    }

    private function copyStoredFile(?string $path, string $diskName, array &$copiedFiles): ?string
    {
        if (! filled($path)) {
            return $path;
        }

        if ($diskName === 'public' && preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        if (str_starts_with($path, '/') || \in_array('..', explode('/', $path), true)) {
            throw new InvalidArgumentException('Media paths must be relative paths inside their storage disk.');
        }

        $disk = Storage::disk($diskName);
        if (! $disk->exists($path)) {
            throw new RuntimeException("Unable to clone missing media file: {$path}");
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $filename = Str::uuid().($extension !== '' ? ".{$extension}" : '');
        $directory = dirname($path);
        $copyPath = $directory === '.' ? $filename : "{$directory}/{$filename}";

        if (! $disk->copy($path, $copyPath)) {
            throw new RuntimeException("Unable to clone media file: {$path}");
        }

        $copiedFiles[] = [$diskName, $copyPath];

        return $copyPath;
    }
}
