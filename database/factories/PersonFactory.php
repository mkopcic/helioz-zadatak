<?php

namespace Database\Factories;

use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * Define the model's default state: a root person (no parent) with a birth year.
     *
     * Attach a parent with `->for($parent, 'parent')`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_year' => fake()->numberBetween(1900, (int) now()->year),
            'parent_id' => null,
        ];
    }

    /**
     * Indicate that the person's birth year is unknown.
     */
    public function withoutBirthYear(): static
    {
        return $this->state(fn (array $attributes) => [
            'birth_year' => null,
        ]);
    }
}
