<?php

namespace Database\Seeders;

use App\Models\Person;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * A large generated family for checking how the app behaves with many people (list, tree, diagram,
 * indexes). Not part of `db:seed`; run it on purpose:
 *
 *     php artisan db:seed --class=LargeFamilySeeder
 *
 * It adds people to what is already there. The data is the same on every run (fixed Faker seed):
 * every person after the first few families gets a random earlier person as parent, takes their
 * last name and is born 18 to 45 years after them (unknown if that would be in the future).
 */
class LargeFamilySeeder extends Seeder
{
    use WithoutModelEvents;

    private const int PEOPLE = 1000;

    private const int FAMILIES = 40;

    public function run(): void
    {
        $faker = fake();
        $faker->seed(2026);

        DB::transaction(function () use ($faker): void {
            /** @var list<Person> $created */
            $created = [];

            for ($index = 0; $index < self::PEOPLE; $index++) {
                $parent = $index < self::FAMILIES ? null : $faker->randomElement($created);
                $birthYear = $parent === null
                    ? $faker->numberBetween(1700, 1800)
                    : $this->childBirthYear($parent->birth_year, $faker->numberBetween(18, 45));

                $created[] = Person::create([
                    'first_name' => $faker->firstName(),
                    'last_name' => $parent->last_name ?? $faker->lastName(),
                    'birth_year' => $birthYear,
                    'parent_id' => $parent?->id,
                ]);
            }
        });
    }

    private function childBirthYear(?int $parentBirthYear, int $parentAge): ?int
    {
        if ($parentBirthYear === null || $parentBirthYear + $parentAge > now()->year) {
            return null;
        }

        return $parentBirthYear + $parentAge;
    }
}
