<?php

namespace App\Rules;

use App\Models\Person;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rejects a parent that is the person themself or one of their descendants.
 *
 * Walks up the ancestor chain from the proposed parent; reaching the person
 * being edited means the new relationship would close a cycle.
 */
class NoParentCycle implements ValidationRule
{
    /**
     * @param  Person|null  $person  The person being updated, or null when creating (a new person has no descendants).
     */
    public function __construct(private ?Person $person) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->person === null || $value === null) {
            return;
        }

        $parentId = (int) $value;

        if ($parentId === $this->person->id) {
            $fail('A person cannot be their own parent.');

            return;
        }

        $visitedIds = [];
        $ancestorId = $parentId;

        while ($ancestorId !== null && ! isset($visitedIds[$ancestorId])) {
            if ($ancestorId === $this->person->id) {
                $fail('The selected parent is a descendant of this person, which would create a cycle.');

                return;
            }

            $visitedIds[$ancestorId] = true;
            $nextAncestorId = Person::query()->whereKey($ancestorId)->value('parent_id');
            $ancestorId = $nextAncestorId === null ? null : (int) $nextAncestorId;
        }
    }
}
