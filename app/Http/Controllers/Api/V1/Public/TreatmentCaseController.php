<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Public\TreatmentCaseResource;
use App\Models\TreatmentCase;
use App\Models\TreatmentDocument;
use App\Models\TreatmentImage;
use App\Services\AuditLogService;
use App\Services\TreatmentCases\TreatmentCaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TreatmentCaseController extends Controller
{
    public function __construct(private readonly TreatmentCaseService $cases) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
            'search' => ['nullable', 'string', 'max:255'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:sort_order,latest,oldest'],
            'direction' => ['nullable', 'in:asc,desc'],
            'doctor_id' => ['nullable', 'integer', 'min:1'],
            'disease_type_id' => ['nullable', 'integer', 'min:1', 'exists:disease_types,id,is_active,1'],
        ]);
        $paginator = $this->cases->publicCases($filters);
        $data = collect($paginator->items())
            ->map(fn (TreatmentCase $case) => (new TreatmentCaseResource($case))->resolve($request))
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Treatment cases retrieved successfully.',
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'has_more_pages' => $paginator->hasMorePages(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $case = $this->cases->publicCase($slug);

        return response()->json([
            'success' => true,
            'message' => 'Treatment case retrieved successfully.',
            'data' => (new TreatmentCaseResource($case))->resolve($request),
        ]);
    }

    public function pdf(string $slug)
    {
        $case = $this->cases->publicCase($slug);
        abort_unless(
            filled($case->generated_pdf_path)
                && $case->pdf_outdated_at === null
                && Storage::disk('local')->exists($case->generated_pdf_path),
            404,
        );
        abort_if(str_starts_with($case->generated_pdf_path, '/') || in_array('..', explode('/', $case->generated_pdf_path), true), 404);

        return Storage::disk('local')->download(
            $case->generated_pdf_path,
            $case->case_code.'-case-study.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function image(int $image)
    {
        $record = TreatmentImage::query()->publiclyVisible()->findOrFail($image);
        abort_if(str_starts_with($record->file_path, '/') || in_array('..', explode('/', $record->file_path), true), 404);

        return $this->privateDiskFile($record->file_path);
    }

    public function document(int $document)
    {
        $record = TreatmentDocument::query()->publiclyVisible()->findOrFail($document);
        abort_if(str_starts_with($record->file_path, '/') || in_array('..', explode('/', $record->file_path), true), 404);
        app(AuditLogService::class)->record('treatment_document.public_downloaded', $record);

        return $this->privateDiskFile(
            $record->file_path,
            $record->original_filename,
            $record->mime_type,
        );
    }

    private function privateDiskFile(string $path, ?string $filename = null, ?string $mime = null)
    {
        abort_if(str_starts_with($path, '/') || in_array('..', explode('/', $path), true), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        if ($filename !== null) {
            return Storage::disk('local')->download($path, basename($filename), [
                'Content-Type' => $mime ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => Storage::disk('local')->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
