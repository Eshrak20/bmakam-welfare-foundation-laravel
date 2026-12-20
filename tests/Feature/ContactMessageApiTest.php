<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessageApiTest extends TestCase
{
    use RefreshDatabase;
    public function test_contact_message_can_be_submitted(): void { $this->postJson('/api/contact-messages', ['name' => 'Visitor', 'email' => 'visitor@example.com', 'phone' => '01700000000', 'subject' => 'Question', 'message' => 'Hello'])->assertCreated()->assertJsonPath('success', true)->assertJsonPath('data.id', 1); $this->assertDatabaseHas('contact_messages', ['email' => 'visitor@example.com', 'status' => 'unread']); }
    public function test_contact_message_validation_errors_are_returned(): void { $this->postJson('/api/contact-messages', ['name' => '', 'email' => 'bad', 'subject' => '', 'message' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'subject', 'message']); }
}
