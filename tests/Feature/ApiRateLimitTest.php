<?php

use Illuminate\Support\Facades\Log;

test('reports the limit and the remaining requests on every API response', function () {
    $this->getJson('/api/people')
        ->assertOk()
        ->assertHeader('X-RateLimit-Limit', '60')
        ->assertHeader('X-RateLimit-Remaining', '59');
});

test('rejects the 61st request within a minute with 429 and logs it as a warning', function () {
    for ($request = 1; $request <= 60; $request++) {
        $this->getJson('/api/people')->assertOk();
    }

    Log::spy();

    $this->getJson('/api/people')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    Log::shouldHaveReceived('log')
        ->withArgs(fn (string $level, string $message) => $level === 'warning'
            && $message === 'API GET /api/people 429')
        ->once();
});

test('counts requests per client IP', function () {
    for ($request = 1; $request <= 60; $request++) {
        $this->getJson('/api/people')->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->getJson('/api/people')
        ->assertOk();
});

test('lets requests through again once the minute has passed', function () {
    for ($request = 1; $request <= 60; $request++) {
        $this->getJson('/api/people')->assertOk();
    }

    $this->getJson('/api/people')->assertTooManyRequests();

    $this->travel(61)->seconds();

    $this->getJson('/api/people')->assertOk();
});
