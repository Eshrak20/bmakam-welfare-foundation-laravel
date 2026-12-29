<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'tc_public_visibility_idx' => ['status', 'is_active', 'publication_approved', 'consent_status'],
        'tc_featured_order_idx' => ['is_featured', 'sort_order', 'published_at'],
        'tc_patient_treatment_date_idx' => ['patient_id', 'treatment_start_date'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('treatment_cases')) {
            $this->addMissingIndexes();

            return;
        }

        Schema::create('treatment_cases', function (Blueprint $table): void {
            $table->id();
            $table->string('case_code')->unique();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->longText('diagnosis')->nullable();
            $table->longText('treatment_details')->nullable();
            $table->longText('treatment_plan')->nullable();
            $table->longText('procedures_performed')->nullable();
            $table->longText('treatment_outcome')->nullable();
            $table->longText('progress_information')->nullable();
            $table->longText('follow_up_information')->nullable();
            $table->date('treatment_start_date')->nullable();
            $table->date('treatment_end_date')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('public_identity_type', 20)->default('anonymous');
            $table->string('public_display_name')->nullable();
            $table->boolean('public_name_approved')->default(false);
            $table->boolean('publish_patient_age')->default(false);
            $table->boolean('publish_patient_gender')->default(false);
            $table->string('consent_status', 20)->default('pending');
            $table->dateTime('consent_at')->nullable();
            $table->text('consent_notes')->nullable();
            $table->string('consent_document_path')->nullable();
            $table->boolean('publication_approved')->default(false);
            $table->dateTime('publication_approved_at')->nullable();
            $table->foreignId('publication_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('published_at')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('generated_pdf_path')->nullable();
            $table->dateTime('pdf_generated_at')->nullable();
            $table->dateTime('pdf_outdated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            foreach (self::INDEXES as $name => $columns) {
                $table->index($columns, $name);
            }
        });
    }

    private function addMissingIndexes(): void
    {
        $missingIndexes = [];
        foreach (self::INDEXES as $name => $columns) {
            if (! Schema::hasIndex('treatment_cases', $name)) {
                $missingIndexes[$name] = $columns;
            }
        }

        if ($missingIndexes === []) {
            return;
        }

        Schema::table('treatment_cases', function (Blueprint $table) use ($missingIndexes): void {
            foreach ($missingIndexes as $name => $columns) {
                $table->index($columns, $name);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_cases');
    }
};
