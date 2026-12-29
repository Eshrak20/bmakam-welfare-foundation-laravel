<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table): void {
            $table->id();
            $table->string('doctor_code')->unique();
            $table->string('full_name');
            $table->string('profile_image_path')->nullable();
            $table->text('qualifications')->nullable();
            $table->string('specialty')->nullable();
            $table->string('designation')->nullable();
            $table->string('medical_registration_number')->nullable();
            $table->string('official_phone')->nullable();
            $table->string('official_email')->nullable();
            $table->text('chamber_address')->nullable();
            $table->string('workplace')->nullable();
            $table->longText('professional_biography')->nullable();
            $table->json('languages')->nullable();
            $table->string('personal_phone')->nullable();
            $table->string('personal_email')->nullable();
            $table->text('personal_address')->nullable();
            $table->longText('internal_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('public_profile_approved')->default(false);
            $table->boolean('public_contact_approved')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'specialty']);
            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
