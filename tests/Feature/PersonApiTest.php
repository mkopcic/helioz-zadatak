<?php

use App\Models\Person;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A valid request body for creating or updating a person.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function personPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Ana',
        'last_name' => 'Horvat',
        'birth_year' => 1950,
        'parent_id' => null,
    ], $overrides);
}

describe('index', function () {
    test('lists all people sorted by last name then first name', function () {
        Person::factory()->create(['first_name' => 'Marko', 'last_name' => 'Šimić']);
        Person::factory()->create(['first_name' => 'Ivo', 'last_name' => 'Babić']);
        Person::factory()->create(['first_name' => 'Ana', 'last_name' => 'Babić']);

        $response = $this->getJson('/api/people');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.first_name', 'Ana')
            ->assertJsonPath('data.1.first_name', 'Ivo')
            ->assertJsonPath('data.2.first_name', 'Marko');
    });

    test('keeps people with the same name in the order they were added', function () {
        $first = Person::factory()->create(['first_name' => 'Ana', 'last_name' => 'Horvat']);
        $second = Person::factory()->create(['first_name' => 'Ana', 'last_name' => 'Horvat']);

        $this->getJson('/api/people')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.1.id', $second->id);
    });
});

describe('store', function () {
    test('creates a person and returns 201 with the person', function () {
        $parent = Person::factory()->create();

        $response = $this->postJson('/api/people', personPayload(['parent_id' => $parent->id]));

        $response->assertCreated()
            ->assertJsonPath('data.first_name', 'Ana')
            ->assertJsonPath('data.last_name', 'Horvat')
            ->assertJsonPath('data.birth_year', 1950)
            ->assertJsonPath('data.parent_id', $parent->id);
        $this->assertDatabaseHas('people', [
            'first_name' => 'Ana',
            'last_name' => 'Horvat',
            'birth_year' => 1950,
            'parent_id' => $parent->id,
        ]);
    });

    test('creates a person without a birth year or parent', function () {
        $response = $this->postJson('/api/people', personPayload(['birth_year' => null]));

        $response->assertCreated()
            ->assertJsonPath('data.birth_year', null)
            ->assertJsonPath('data.parent_id', null);
        $this->assertDatabaseCount('people', 1);
    });

    test('returns 422 when first and last name are missing', function () {
        $response = $this->postJson('/api/people', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name' => 'The first name field is required.',
                'last_name' => 'The last name field is required.',
            ]);
        $this->assertDatabaseEmpty('people');
    });

    test('returns 422 when a name is longer than 100 characters', function (string $field, string $message) {
        $response = $this->postJson('/api/people', personPayload([$field => str_repeat('a', 101)]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseEmpty('people');
    })->with([
        'first name' => ['first_name', 'The first name field must not be greater than 100 characters.'],
        'last name' => ['last_name', 'The last name field must not be greater than 100 characters.'],
    ]);

    test('returns 422 for an invalid birth year', function (mixed $birthYear, string $message) {
        $this->travelTo(Carbon::parse('2026-06-01'));

        $response = $this->postJson('/api/people', personPayload(['birth_year' => $birthYear]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['birth_year' => $message]);
        $this->assertDatabaseEmpty('people');
    })->with([
        'next year' => [2027, 'The birth year field must not be greater than 2026.'],
        'zero' => [0, 'The birth year field must be at least 1.'],
        'not a number' => ['abc', 'The birth year field must be an integer.'],
    ]);

    test('accepts the current year as birth year', function () {
        $this->travelTo(Carbon::parse('2026-06-01'));

        $response = $this->postJson('/api/people', personPayload(['birth_year' => 2026]));

        $response->assertCreated();
    });

    test('returns 422 when the parent does not exist', function () {
        $response = $this->postJson('/api/people', personPayload(['parent_id' => 999]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['parent_id' => 'The selected parent id is invalid.']);
        $this->assertDatabaseEmpty('people');
    });

    test('trims names and treats a name of only spaces as missing', function () {
        $this->postJson('/api/people', personPayload(['first_name' => '  Ana  ', 'last_name' => '   ']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['last_name' => 'The last name field is required.'])
            ->assertJsonMissingValidationErrors(['first_name']);

        $this->postJson('/api/people', personPayload(['first_name' => '  Ana  ']))
            ->assertCreated()
            ->assertJsonPath('data.first_name', 'Ana');
    });

    test('returns 422 for values of the wrong type', function (string $field, mixed $value, string $message) {
        $response = $this->postJson('/api/people', personPayload([$field => $value]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseEmpty('people');
    })->with([
        'name as a number' => ['first_name', 123, 'The first name field must be a string.'],
        'name as a list' => ['last_name', ['Horvat'], 'The last name field must be a string.'],
        'parent as text' => ['parent_id', 'abc', 'The parent id field must be an integer.'],
    ]);

    test('accepts a birth year sent as a numeric string and returns it as a number', function () {
        $response = $this->postJson('/api/people', personPayload(['birth_year' => '1950']));

        $response->assertCreated()
            ->assertJsonPath('data.birth_year', 1950);
    });

    test('ignores fields that are not part of a person', function () {
        $response = $this->postJson('/api/people', personPayload(['id' => 500, 'created_at' => '2000-01-01']));

        $response->assertCreated();
        expect($response->json('data.id'))->not->toBe(500)
            ->and(Person::query()->sole()->created_at->year)->not->toBe(2000);
    });
});

describe('show', function () {
    test('returns the person', function () {
        $person = Person::factory()->withoutBirthYear()->create([
            'first_name' => 'Matej "Mate"',
            'last_name' => 'Žužul',
        ]);

        $response = $this->getJson("/api/people/{$person->id}");

        $response->assertOk()
            ->assertExactJson(['data' => [
                'id' => $person->id,
                'first_name' => 'Matej "Mate"',
                'last_name' => 'Žužul',
                'birth_year' => null,
                'parent_id' => null,
            ]]);
    });

    test('returns 404 for a missing person', function () {
        $response = $this->getJson('/api/people/999');

        $response->assertNotFound();
    });
});

describe('update', function () {
    test('updates the person and returns 200', function () {
        $person = Person::factory()->create();
        $newParent = Person::factory()->create();

        $response = $this->putJson("/api/people/{$person->id}", personPayload([
            'first_name' => 'Ivana',
            'parent_id' => $newParent->id,
        ]));

        $response->assertOk()
            ->assertJsonPath('data.first_name', 'Ivana')
            ->assertJsonPath('data.parent_id', $newParent->id);
        $this->assertDatabaseHas('people', [
            'id' => $person->id,
            'first_name' => 'Ivana',
            'parent_id' => $newParent->id,
        ]);
    });

    test('returns 422 when a person is set as their own parent', function () {
        $person = Person::factory()->create();

        $response = $this->putJson("/api/people/{$person->id}", personPayload(['parent_id' => $person->id]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['parent_id' => 'A person cannot be their own parent.']);
        expect($person->fresh()->parent_id)->toBeNull();
    });

    test('returns 422 when the new parent is a descendant', function (int $generationsDown) {
        $person = Person::factory()->create();
        $descendant = $person;
        for ($generation = 0; $generation < $generationsDown; $generation++) {
            $descendant = Person::factory()->for($descendant, 'parent')->create();
        }

        $response = $this->putJson("/api/people/{$person->id}", personPayload(['parent_id' => $descendant->id]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'parent_id' => 'The selected parent is a descendant of this person, which would create a cycle.',
            ]);
        expect($person->fresh()->parent_id)->toBeNull();
    })->with([
        'child' => [1],
        'great-grandchild' => [3],
        'twenty generations down' => [20],
    ]);

    test('checks all ancestors with the same number of queries at any depth', function () {
        $queriesForChainOf = function (int $generations): int {
            $deepest = Person::factory()->create();
            for ($generation = 1; $generation < $generations; $generation++) {
                $deepest = Person::factory()->for($deepest, 'parent')->create();
            }
            $person = Person::factory()->create();

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->putJson("/api/people/{$person->id}", personPayload(['parent_id' => $deepest->id]))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        expect($queriesForChainOf(20))->toBe($queriesForChainOf(2));
    });

    test('still answers when the data already contains a cycle', function () {
        $first = Person::factory()->create();
        $second = Person::factory()->for($first, 'parent')->create();
        // Corrupt data written around the API (for example two concurrent updates).
        DB::table('people')->where('id', $first->id)->update(['parent_id' => $second->id]);
        $person = Person::factory()->create();

        $response = $this->putJson("/api/people/{$person->id}", personPayload(['parent_id' => $first->id]));

        $response->assertOk();
    });

    test('allows moving a person under someone in another branch', function () {
        $root = Person::factory()->create();
        $child = Person::factory()->for($root, 'parent')->create();
        $grandchild = Person::factory()->for($child, 'parent')->create();
        $otherRoot = Person::factory()->create();

        $response = $this->putJson("/api/people/{$grandchild->id}", personPayload(['parent_id' => $otherRoot->id]));

        $response->assertOk();
        expect($grandchild->fresh()->parent_id)->toBe($otherRoot->id);
    });

    test('allows clearing the parent', function () {
        $parent = Person::factory()->create();
        $child = Person::factory()->for($parent, 'parent')->create();

        $response = $this->putJson("/api/people/{$child->id}", personPayload(['parent_id' => null]));

        $response->assertOk()
            ->assertJsonPath('data.parent_id', null);
        expect($child->fresh()->parent_id)->toBeNull();
    });

    test('returns 404 for a missing person', function () {
        $response = $this->putJson('/api/people/999', personPayload());

        $response->assertNotFound();
    });
});

describe('destroy', function () {
    test('deletes the person and keeps their children without a parent', function () {
        $person = Person::factory()->create();
        $children = Person::factory()->count(2)->for($person, 'parent')->create();
        $grandchild = Person::factory()->for($children->first(), 'parent')->create();

        $response = $this->deleteJson("/api/people/{$person->id}");

        $response->assertNoContent();
        $this->assertModelMissing($person);
        foreach ($children as $child) {
            $this->assertModelExists($child);
            expect($child->fresh()->parent_id)->toBeNull();
        }
        expect($grandchild->fresh()->parent_id)->toBe($children->first()->id);
    });

    test('returns 404 for a missing person', function () {
        $response = $this->deleteJson('/api/people/999');

        $response->assertNotFound();
    });
});
