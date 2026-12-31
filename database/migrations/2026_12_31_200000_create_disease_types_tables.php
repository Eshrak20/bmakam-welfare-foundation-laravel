<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disease_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name_en');
            $table->string('name_bn');
            $table->string('name_ar');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('disease_type_patient', function (Blueprint $table): void {
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('disease_type_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['patient_id', 'disease_type_id']);
            $table->index('disease_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disease_type_patient');
        Schema::dropIfExists('disease_types');
    }
};
