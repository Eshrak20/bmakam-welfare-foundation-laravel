<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonationApiTest extends TestCase
{
    use RefreshDatabase;
    public function test_donation_can_be_submitted(): void { $response = $this->postJson('/api/donations', ['donor_name' => 'A Donor', 'email' => 'donor@example.com', 'phone' => '01700000000', 'amount' => 1000, 'payment_method' => 'bank_transfer', 'transaction_id' => 'TX-1', 'message' => 'Thank you']); $response->assertCreated()->assertJsonPath('success', true)->assertJsonPath('data.id', 1); $this->assertDatabaseHas('donations', ['email' => 'donor@example.com', 'status' => 'pending']); }
    public function test_donation_validation_errors_are_returned(): void { $this->postJson('/api/donations', ['donor_name' => '', 'email' => 'bad', 'amount' => 0, 'payment_method' => ''])->assertUnprocessable()->assertJsonValidationErrors(['donor_name', 'email', 'amount', 'payment_method']); }
}
