<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('treatment_case_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('file_size');
            $table->string('document_type', 50)->default('other');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(false);
            $table->boolean('public_approved')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['treatment_case_id', 'is_active', 'is_public', 'public_approved', 'sort_order'], 'treatment_docs_public_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_documents');
    }
};
