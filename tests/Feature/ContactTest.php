<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContactTest extends TestCase
{
    private function payload(): array
    {
        return ['name' => 'Alex Rivera', 'email' => 'alex@example.com', 'subject' => 'Project inquiry', 'message' => 'I would like to discuss a new booking platform.', 'website' => '', 'started_at' => now()->subSeconds(10)->timestamp];
    }

    public function test_valid_contact_is_stored_and_returns_success(): void
    {
        $this->from('/')->post('/contact', $this->payload())->assertRedirect('/')->assertSessionHas('success');
        $this->assertDatabaseHas('contact_inquiries', ['email' => 'alex@example.com', 'subject' => 'Project inquiry']);
    }

    public function test_required_contact_fields_are_validated(): void
    {
        $this->post('/contact', [])->assertSessionHasErrors(['name', 'email', 'subject', 'message', 'started_at']);
        $this->assertDatabaseCount('contact_inquiries', 0);
    }

    public function test_spam_honeypot_and_fast_submission_are_rejected(): void
    {
        $this->post('/contact', [...$this->payload(), 'website' => 'https://spam.example'])->assertSessionHasErrors('website');
        $this->post('/contact', [...$this->payload(), 'started_at' => now()->timestamp])->assertSessionHasErrors('message');
        $this->assertDatabaseCount('contact_inquiries', 0);
    }

    public function test_contact_rate_limit_rejects_excess_submissions(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $this->payload());
        }
        $this->post('/contact', $this->payload())->assertTooManyRequests();
        $this->assertDatabaseCount('contact_inquiries', 5);
    }
}
