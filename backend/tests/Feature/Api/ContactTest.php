<?php

use App\Enums\ContactStatus;
use App\Models\ContactSubmission;

describe('POST /api/v1/contact', function () {
    it('creates a contact submission', function () {
        $this->postJson('/api/v1/contact', [
            'name'    => 'John Doe',
            'email'   => 'john@example.com',
            'subject' => 'Test Subject',
            'message' => 'This is a test message that is long enough.',
        ])
            ->assertStatus(201)
            ->assertJson(['success' => true, 'message' => 'Contact form submitted successfully'])
            ->assertJsonPath('data.name', 'John Doe')
            ->assertJsonPath('data.email', 'john@example.com')
            ->assertJsonPath('data.subject', 'Test Subject')
            ->assertJsonPath('data.status', ContactStatus::New->value);

        $this->assertDatabaseHas('contact_submissions', [
            'name'    => 'John Doe',
            'email'   => 'john@example.com',
            'subject' => 'Test Subject',
            'status'  => ContactStatus::New->value,
        ]);
    });

    it('returns 422 when required fields are missing', function () {
        $this->postJson('/api/v1/contact', [])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    });

    it('returns 422 when email is invalid', function () {
        $this->postJson('/api/v1/contact', [
            'name'    => 'John Doe',
            'email'   => 'not-an-email',
            'subject' => 'Test Subject',
            'message' => 'This is a test message that is long enough.',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    it('returns 422 when message is too short', function () {
        $this->postJson('/api/v1/contact', [
            'name'    => 'John Doe',
            'email'   => 'john@example.com',
            'subject' => 'Test Subject',
            'message' => 'Short',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    });
});
