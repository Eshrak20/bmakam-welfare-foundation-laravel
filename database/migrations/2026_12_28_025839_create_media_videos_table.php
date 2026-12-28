
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_videos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('media_categories')
                ->restrictOnDelete();

            $table->string('title_en')->nullable();
            $table->string('title_bn')->nullable();
            $table->string('title_ar')->nullable();

            $table->string('slug')->nullable()->unique();

            $table->string('video_type', 20)->default('youtube');

            $table->text('video_url')->nullable();
            $table->string('video_id')->nullable();
            $table->string('video_path')->nullable();

            $table->string('thumbnail')->nullable();

            $table->unsignedInteger('duration')->nullable();

            $table->string('event_name_en')->nullable();
            $table->string('event_name_bn')->nullable();
            $table->string('event_name_ar')->nullable();

            $table->date('event_date')->nullable();

            $table->string('location_en')->nullable();
            $table->string('location_bn')->nullable();
            $table->string('location_ar')->nullable();

            $table->longText('description_en')->nullable();
            $table->longText('description_bn')->nullable();
            $table->longText('description_ar')->nullable();

            $table->boolean('is_featured')->default(false);

            $table->unsignedInteger('sort_order')->default(0);

            $table->string('status', 20)->default('draft');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status']);
            $table->index(['event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_videos');
    }
};
