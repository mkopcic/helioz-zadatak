<?php

use App\Models\Person;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;

/**
 * The latest activity recorded for a person.
 */
function latestActivityFor(Person $person): ?Activity
{
    return Activity::query()
        ->where('subject_type', $person->getMorphClass())
        ->where('subject_id', $person->id)
        ->latest('id')
        ->first();
}

test('records a created person with its attributes and the API as source', function () {
    $response = $this->postJson('/api/people', [
        'first_name' => 'Ana',
        'last_name' => 'Horvat',
        'birth_year' => 1950,
    ]);

    $response->assertCreated();
    $activity = latestActivityFor(Person::findOrFail($response->json('data.id')));
    expect($activity->log_name)->toBe('people')
        ->and($activity->event)->toBe('created')
        ->and($activity->description)->toBe('Created Ana Horvat (1950)')
        ->and($activity->attribute_changes['attributes'])->toMatchArray([
            'first_name' => 'Ana',
            'last_name' => 'Horvat',
            'birth_year' => 1950,
            'parent_id' => null,
        ])
        ->and($activity->properties['source'])->toMatchArray([
            'type' => 'api',
            'method' => 'POST',
            'path' => 'api/people',
        ]);
});

test('records an update with only the changed fields, old and new', function () {
    $person = Person::factory()->create(['first_name' => 'Ana', 'last_name' => 'Horvat', 'birth_year' => 1950]);

    $this->putJson("/api/people/{$person->id}", [
        'first_name' => 'Ivana',
        'last_name' => 'Horvat',
        'birth_year' => 1950,
    ])->assertOk();

    $activity = latestActivityFor($person);
    expect($activity->event)->toBe('updated')
        ->and($activity->description)->toBe('Updated Ivana Horvat (1950)')
        ->and($activity->attribute_changes->all())->toBe([
            'attributes' => ['first_name' => 'Ivana'],
            'old' => ['first_name' => 'Ana'],
        ]);
});

test('records a parent change as moved, naming the old and the new parent', function () {
    $oldParent = Person::factory()->create(['first_name' => 'Josip', 'last_name' => 'Horvat', 'birth_year' => 1922]);
    $newParent = Person::factory()->withoutBirthYear()->create(['first_name' => 'Nikola', 'last_name' => 'Babić']);
    $person = Person::factory()->for($oldParent, 'parent')->create(['first_name' => 'Ana', 'last_name' => 'Horvat', 'birth_year' => 1950]);

    $this->putJson("/api/people/{$person->id}", [
        'first_name' => 'Ana',
        'last_name' => 'Horvat',
        'birth_year' => 1950,
        'parent_id' => $newParent->id,
    ])->assertOk();

    $activity = latestActivityFor($person);
    expect($activity->event)->toBe('moved')
        ->and($activity->description)->toBe('Moved Ana Horvat (1950) from Josip Horvat (1922) to Nikola Babić')
        ->and($activity->attribute_changes->all())->toBe([
            'attributes' => ['parent_id' => $newParent->id],
            'old' => ['parent_id' => $oldParent->id],
        ]);
});

test('records a delete with the children that were kept without a parent', function () {
    $person = Person::factory()->create(['first_name' => 'Josip', 'last_name' => 'Horvat', 'birth_year' => 1922]);
    $children = Person::factory()->count(2)->for($person, 'parent')->create();

    $this->deleteJson("/api/people/{$person->id}")->assertNoContent();

    $activity = latestActivityFor($person);
    expect($activity->event)->toBe('deleted')
        ->and($activity->description)->toBe('Deleted Josip Horvat (1922)')
        ->and($activity->attribute_changes['old'])->toMatchArray(['first_name' => 'Josip', 'last_name' => 'Horvat'])
        ->and($activity->properties['children_kept_without_parent'])->toBe($children->pluck('id')->all());
});

test('does not record a rejected update', function () {
    $person = Person::factory()->create();
    $child = Person::factory()->for($person, 'parent')->create();
    $activityCount = Activity::query()->count();

    $this->putJson("/api/people/{$person->id}", [
        'first_name' => $person->first_name,
        'last_name' => $person->last_name,
        'parent_id' => $child->id,
    ])->assertUnprocessable();

    expect(Activity::query()->count())->toBe($activityCount);
});

test('records changes made outside the API with the console as source', function () {
    $person = Person::factory()->create();

    expect(latestActivityFor($person)->properties['source'])->toBe(['type' => 'console']);
});

test('does not record the sample family created by the seeder', function () {
    $this->seed();

    expect(Person::query()->count())->toBe(16)
        ->and(Activity::query()->count())->toBe(0);
});

test('mirrors every activity to the application log', function () {
    Log::spy();

    $response = $this->postJson('/api/people', ['first_name' => 'Ana', 'last_name' => 'Horvat']);

    $response->assertCreated();
    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message, array $context) => $message === 'Activity: Created Ana Horvat'
            && $context['event'] === 'created'
            && $context['subject'] === 'Person#'.$response->json('data.id')
            && $context['properties']['source']['type'] === 'api')
        ->once();
});

test('cleans the activity log every day', function () {
    $cleanup = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains((string) $event->command, 'activitylog:clean --force'));

    expect($cleanup)->not->toBeNull()
        ->and($cleanup->expression)->toBe('0 0 * * *');
});

test('the cleanup removes entries older than a year and keeps newer ones', function () {
    $this->travel(-400)->days();
    $old = Person::factory()->create();
    $this->travelBack();
    $recent = Person::factory()->create();

    $this->artisan('activitylog:clean --force')->assertSuccessful();

    expect(latestActivityFor($old))->toBeNull()
        ->and(latestActivityFor($recent))->not->toBeNull();
});
