<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropIndex('doctors_is_active_specialty_index');
            $table->text('specialty')->nullable()->change();
            $table->text('designation')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->string('specialty')->nullable()->change();
            $table->string('designation')->nullable()->change();
            $table->index(['is_active', 'specialty']);
        });
    }
};
