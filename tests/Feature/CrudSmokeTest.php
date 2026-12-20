<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Donation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrudSmokeTest extends TestCase
{
    use RefreshDatabase;
    public function test_donation_crud_persists_and_updates(): void { $donation = Donation::create(['donor_name' => 'A', 'email' => 'a@example.com', 'amount' => 10, 'payment_method' => 'cash', 'status' => 'pending']); $donation->update(['status' => 'verified']); $this->assertDatabaseHas('donations', ['id' => $donation->id, 'status' => 'verified']); $donation->delete(); $this->assertDatabaseMissing('donations', ['id' => $donation->id]); }
    public function test_contact_message_crud_persists_and_updates(): void { $message = ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'subject' => 'Hi', 'message' => 'Hello', 'status' => 'unread']); $message->update(['status' => 'replied']); $this->assertDatabaseHas('contact_messages', ['id' => $message->id, 'status' => 'replied']); $message->delete(); $this->assertDatabaseMissing('contact_messages', ['id' => $message->id]); }
}
