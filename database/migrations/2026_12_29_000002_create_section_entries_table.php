<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('section_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->foreignId('media_category_id')->constrained('media_categories')->restrictOnDelete();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->string('title_ar')->nullable();
            $table->string('slug');
            $table->longText('short_description_en')->nullable();
            $table->longText('short_description_bn')->nullable();
            $table->longText('short_description_ar')->nullable();
            $table->longText('description_en')->nullable();
            $table->longText('description_bn')->nullable();
            $table->longText('description_ar')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_home')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title_en')->nullable();
            $table->string('seo_title_bn')->nullable();
            $table->string('seo_title_ar')->nullable();
            $table->longText('seo_description_en')->nullable();
            $table->longText('seo_description_bn')->nullable();
            $table->longText('seo_description_ar')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['section_id', 'slug']);
            $table->index(['section_id', 'status', 'is_active', 'sort_order']);
            $table->index(['media_category_id', 'status', 'is_active']);
            $table->index(['show_on_home', 'is_featured', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('section_entries');
    }
};
