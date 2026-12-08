<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonRequest;
use App\Http\Resources\PersonResource;
use App\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PersonController extends Controller
{
    /**
     * List all people.
     *
     * Sorted by last name, then first name (then id, so people with the same name keep a stable order).
     * No pagination (out of scope for this task).
     */
    public function index(): AnonymousResourceCollection
    {
        $people = Person::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get();

        return PersonResource::collection($people);
    }

    /**
     * Create a person.
     *
     * A new person has no descendants, so only the parent's existence is checked.
     */
    public function store(PersonRequest $request): JsonResponse
    {
        $person = Person::create($request->validated());

        return (new PersonResource($person))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show a person.
     */
    public function show(Person $person): PersonResource
    {
        return new PersonResource($person);
    }

    /**
     * Update a person.
     *
     * Rejects a parent that is the person themself or one of their descendants (`422`).
     */
    public function update(PersonRequest $request, Person $person): PersonResource
    {
        $person->update($request->validated());

        return new PersonResource($person);
    }

    /**
     * Delete a person.
     *
     * Their children are kept and their `parent_id` becomes `null` (foreign key `ON DELETE SET NULL`).
     */
    public function destroy(Person $person): Response
    {
        $person->delete();

        return response()->noContent();
    }
}
