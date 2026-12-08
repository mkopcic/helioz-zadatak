<?php

namespace App\Rules;

use App\Models\Person;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Rejects a parent that is the person themself or one of their descendants.
 *
 * Collects every ancestor of the proposed parent in one recursive query; finding the person being
 * edited among them means the new relationship would close a cycle.
 */
class NoParentCycle implements ValidationRule
{
    /**
     * Ancestors of a person (the person included), walking up `parent_id`.
     *
     * `UNION` (not `UNION ALL`) drops rows already seen, so the query also ends on data that already
     * contains a cycle. Query builder has no CTE support in Laravel 13, hence SQL with bound values.
     * Works on SQLite, MySQL 8, MariaDB and PostgreSQL (SQL Server would need `WITH` without `RECURSIVE`).
     */
    private const string IS_ANCESTOR_SQL = <<<'SQL'
        WITH RECURSIVE ancestors (id, parent_id) AS (
            SELECT id, parent_id FROM people WHERE id = ?
            UNION
            SELECT people.id, people.parent_id FROM people JOIN ancestors ON people.id = ancestors.parent_id
        )
        SELECT EXISTS (SELECT 1 FROM ancestors WHERE id = ?)
        SQL;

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

        if ((bool) DB::scalar(self::IS_ANCESTOR_SQL, [$parentId, $this->person->id])) {
            $fail('The selected parent is a descendant of this person, which would create a cycle.');
        }
    }
}
