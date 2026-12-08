<?php

namespace Database\Seeders;

use App\Models\Person;
use Illuminate\Database\Seeder;

/**
 * Seeds a fixed sample family so the tree is visible right after `php artisan migrate --seed`.
 *
 * The data is deliberately hand-written (not random): several roots, four generations,
 * people without a birth year, a person without relatives, and names with diacritics,
 * quotes, an apostrophe and parentheses to exercise escaping in the Mermaid diagram.
 */
class PersonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->families() as $root) {
            $this->createWithDescendants($root, null);
        }
    }

    /**
     * Create a person and, recursively, all of their descendants.
     *
     * @param  array{0: string, 1: string, 2: int|null, 3?: list<array<mixed>>}  $person  [first name, last name, birth year, children]
     */
    private function createWithDescendants(array $person, ?Person $parent): void
    {
        $created = Person::create([
            'first_name' => $person[0],
            'last_name' => $person[1],
            'birth_year' => $person[2],
            'parent_id' => $parent?->id,
        ]);

        /** @var list<array{0: string, 1: string, 2: int|null, 3?: list<array<mixed>>}> $children */
        $children = $person[3] ?? [];

        foreach ($children as $child) {
            $this->createWithDescendants($child, $created);
        }
    }

    /**
     * The sample family trees, one entry per root.
     *
     * @return list<array{0: string, 1: string, 2: int|null, 3?: list<array<mixed>>}>
     */
    private function families(): array
    {
        return [
            ['Josip', 'Horvat', 1922, [
                ['Marija', 'Kovačić', 1948, [
                    ['Ana', 'Kovačić', 1972, [
                        ['Luka', 'Kovačić', 1998],
                        ['Petra', 'Kovačić', 2001],
                    ]],
                    ['Ivan', 'Kovačić', 1976],
                ]],
                ['Stjepan', 'Horvat', 1951, [
                    ['Đurđica', 'Horvat', null, [
                        ['Matej "Mate"', 'Horvat', 2010],
                    ]],
                ]],
                ['Zvonimir', 'Horvat', null],
            ]],
            ['Nikola', 'Babić', 1930, [
                ['Ljiljana', 'Šimić', 1958, [
                    ['Željko', 'Šimić', 1985, [
                        ['Lucija', 'Šimić', 2015],
                    ]],
                ]],
                ['Dario', "O'Brien-Babić", 1962],
            ]],
            ['Ana-Marija (Mara)', 'Žužul', null],
        ];
    }
}
