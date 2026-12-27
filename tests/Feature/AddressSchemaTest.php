<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddressSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_addresses_do_not_have_a_street_column(): void
    {
        $this->assertFalse(Schema::hasColumn('addresses', 'street'));
    }
}
