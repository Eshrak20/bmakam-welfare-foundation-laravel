<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refer_names', function (Blueprint $table): void {
            $table->string('activation_token_hash', 64)->nullable()->unique()->after('account_status');
            $table->timestamp('activation_expires_at')->nullable()->after('activation_token_hash');
            $table->timestamp('activated_at')->nullable()->after('activation_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('refer_names', function (Blueprint $table): void {
            $table->dropColumn(['activated_at', 'activation_expires_at', 'activation_token_hash']);
        });
    }
};
