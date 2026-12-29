<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table): void {
            $table->id();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->string('title_ar')->nullable();
            $table->string('slug')->unique();
            $table->longText('description_en')->nullable();
            $table->longText('description_bn')->nullable();
            $table->longText('description_ar')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_home')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'show_on_home', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sections');
    }
};
