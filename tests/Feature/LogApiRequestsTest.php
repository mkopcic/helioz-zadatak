<?php

use App\Models\Person;
use Illuminate\Support\Facades\Log;

test('logs a successful API request as info with status and duration', function () {
    Log::spy();

    $this->getJson('/api/people')->assertOk();

    Log::shouldHaveReceived('log')
        ->withArgs(fn (string $level, string $message, array $context) => $level === 'info'
            && $message === 'API GET /api/people 200'
            && $context['status'] === 200
            && is_float($context['duration_ms']))
        ->once();
});

test('logs a rejected cycle as a warning with the validation errors', function () {
    $person = Person::factory()->create();
    $child = Person::factory()->for($person, 'parent')->create();
    Log::spy();

    $this->putJson("/api/people/{$person->id}", [
        'first_name' => $person->first_name,
        'last_name' => $person->last_name,
        'parent_id' => $child->id,
    ])->assertUnprocessable();

    Log::shouldHaveReceived('log')
        ->withArgs(fn (string $level, string $message, array $context) => $level === 'warning'
            && $message === "API PUT /api/people/{$person->id} 422"
            && $context['errors'] === [
                'parent_id' => ['The selected parent is a descendant of this person, which would create a cycle.'],
            ])
        ->once();
});

test('logs a request for a missing person as a warning', function () {
    Log::spy();

    $this->getJson('/api/people/999')->assertNotFound();

    Log::shouldHaveReceived('log')
        ->withArgs(fn (string $level, string $message) => $level === 'warning' && $message === 'API GET /api/people/999 404')
        ->once();
});
