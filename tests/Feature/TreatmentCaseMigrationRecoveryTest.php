<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TreatmentCaseMigrationRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_case_table_migration_repairs_missing_indexes_on_retry(): void
    {
        Schema::table('treatment_cases', function (Blueprint $table): void {
            $table->dropIndex('tc_public_visibility_idx');
        });

        $migration = require database_path('migrations/2026_12_29_100003_create_treatment_cases_table.php');
        $migration->up();
        $migration->up();

        foreach ([
            'tc_public_visibility_idx',
            'tc_featured_order_idx',
            'tc_patient_treatment_date_idx',
        ] as $index) {
            $this->assertTrue(Schema::hasIndex('treatment_cases', $index));
        }
    }
}
