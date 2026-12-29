<?php

namespace App\Services\TreatmentCases;

use App\Models\TreatmentCase;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class TreatmentCasePdfService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function generate(TreatmentCase $case): string
    {
        if (! class_exists(\Dompdf\Dompdf::class)) {
            throw new RuntimeException(
                'PDF generation is unavailable until Dompdf compatibility is verified on the production host and the library is installed.',
            );
        }
        $missingExtensions = array_values(array_filter(
            ['dom', 'mbstring', 'gd'],
            static fn (string $extension): bool => ! extension_loaded($extension),
        ));
        if ($missingExtensions !== []) {
            throw new RuntimeException(
                'PDF generation requires these PHP extensions in the active runtime: '.implode(', ', $missingExtensions).'.',
            );
        }

        $case->loadMissing([
            'patient:id,age,date_of_birth,gender',
            'doctors' => fn ($query) => $query->where('is_active', true)->where('public_profile_approved', true),
            'images' => fn ($query) => $query->where('is_active', true)
                ->where('is_public', true)->where('public_approved', true),
        ]);
        if (! $case->isPubliclyVisible()) {
            throw new RuntimeException('Only currently approved public treatment cases can generate a public PDF.');
        }

        $html = view('pdf.treatment-case', ['case' => $case])->render();
        $options = new \Dompdf\Options();
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot(storage_path('app/private'));

        $pdf = new \Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        $path = 'treatment-cases/pdfs/'.Str::uuid().'.pdf';
        if (! Storage::disk('local')->put($path, $pdf->output())) {
            throw new RuntimeException('Unable to store the generated treatment case PDF.');
        }

        $oldPath = $case->generated_pdf_path;
        try {
            DB::transaction(function () use ($case, $path, $oldPath): void {
                if (! $case->fresh()->isPubliclyVisible()) {
                    throw new RuntimeException('Consent or publication approval changed during PDF generation.');
                }

                $case->forceFill([
                    'generated_pdf_path' => $path,
                    'pdf_generated_at' => now(),
                    'pdf_outdated_at' => null,
                ])->save();
                app(TreatmentFileService::class)->deletePrivateAfterCommit($oldPath);
                $this->audit->record('treatment_case.pdf_generated', $case);
            });
        } catch (\Illuminate\Database\QueryException|\RuntimeException $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return $path;
    }

    public function markOutdated(TreatmentCase $case): void
    {
        if (filled($case->generated_pdf_path)) {
            $case->forceFill(['pdf_outdated_at' => now()])->saveQuietly();
        }
    }
}
