<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('section_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_entry_id')->constrained('section_entries')->cascadeOnDelete();
            $table->string('image');
            $table->text('caption_en')->nullable();
            $table->text('caption_bn')->nullable();
            $table->text('caption_ar')->nullable();
            $table->longText('description_en')->nullable();
            $table->longText('description_bn')->nullable();
            $table->longText('description_ar')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['section_entry_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('section_images');
    }
};
