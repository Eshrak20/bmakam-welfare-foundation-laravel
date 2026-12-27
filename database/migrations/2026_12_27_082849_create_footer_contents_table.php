<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('footer_contents', function (Blueprint $table) {
            $table->id();

            // Long Description
            $table->longText('long_description_en')->nullable();
            $table->longText('long_description_bn')->nullable();
            $table->longText('long_description_ar')->nullable();

            // Highlighted Description
            $table->longText('highlighted_description_en')->nullable();
            $table->longText('highlighted_description_bn')->nullable();
            $table->longText('highlighted_description_ar')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('footer_contents');
    }
};