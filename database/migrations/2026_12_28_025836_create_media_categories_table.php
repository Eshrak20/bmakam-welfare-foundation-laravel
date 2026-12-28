
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_categories', function (Blueprint $table) {
            $table->id();

            $table->string('name_en');
            $table->string('name_bn');
            $table->string('name_ar')->nullable();

            $table->string('slug')->unique();

            $table->string('image')->nullable();

            $table->longText('description_en')->nullable();
            $table->longText('description_bn')->nullable();
            $table->longText('description_ar')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_categories');
    }
};
