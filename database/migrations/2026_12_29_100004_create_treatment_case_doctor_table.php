<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_case_doctor', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('treatment_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->string('role')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['treatment_case_id', 'doctor_id']);
            $table->index(['doctor_id', 'treatment_case_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_case_doctor');
    }
};
