<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treatment_cases', function (Blueprint $table): void {
            $table->boolean('public_disease_types_approved')->default(false);
            $table->dateTime('public_disease_types_approved_at')->nullable();
            $table->foreignId('public_disease_types_approved_by')->nullable()
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('treatment_cases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('public_disease_types_approved_by');
            $table->dropColumn([
                'public_disease_types_approved',
                'public_disease_types_approved_at',
            ]);
        });
    }
};
