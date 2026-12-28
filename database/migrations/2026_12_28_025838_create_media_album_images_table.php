
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_album_images', function (Blueprint $table) {
            $table->id();

            $table->foreignId('album_id')
                ->constrained('media_albums')
                ->cascadeOnDelete();

            $table->string('image');

            $table->string('thumbnail')->nullable();

            $table->text('caption_en')->nullable();
            $table->text('caption_bn')->nullable();
            $table->text('caption_ar')->nullable();

            $table->string('alt_en')->nullable();
            $table->string('alt_bn')->nullable();
            $table->string('alt_ar')->nullable();

            $table->string('credit')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['album_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_album_images');
    }
};
