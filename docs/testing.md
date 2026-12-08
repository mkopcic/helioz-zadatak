# Testing and code quality

Three tools keep the backend honest. All are dev dependencies installed by `composer install`;
nothing extra needs to be set up.

| Tool                                   | Purpose                        | Config                       |
| -------------------------------------- | ------------------------------ | ---------------------------- |
| [Pest](https://pestphp.com) 5          | Automated tests                | `tests/Pest.php`, `phpunit.xml` |
| [Larastan](https://github.com/larastan/larastan) 3 (PHPStan) | Static analysis | `phpstan.neon`               |
| [Laravel Pint](https://laravel.com/docs/pint) | Code style (formatter)  | Laravel preset, no `pint.json` |

## Quick reference

```bash
composer check        # everything below, in order: style check, static analysis, tests
composer test         # Pest test suite
composer analyse      # Larastan / PHPStan
composer lint         # Pint: fix code style
composer lint:check   # Pint: report style issues without changing files
```

`composer check` is the one command to run before committing.

---

## Pest (tests)

```bash
php artisan test                         # whole suite
php artisan test --filter="cannot be their own parent"
php artisan test tests/Feature/PersonApiTest.php
vendor/bin/pest                          # runner directly, same arguments
```

- **Feature tests** (`tests/Feature`) extend `Tests\TestCase` and use `RefreshDatabase`
  (configured once in `tests/Pest.php`), so every test starts with a fresh, migrated database.
- **Test database:** in-memory SQLite, set in `phpunit.xml` (`DB_DATABASE=:memory:`).
  The development database `database/database.sqlite` is never touched by tests.
- **Unit tests** (`tests/Unit`) are plain Pest tests without the Laravel application.
- New tests: `php artisan make:test --pest PersonApiTest` (add `--unit` for a unit test).

### What is tested

The focus is on the data-integrity rules from the task, tested through the HTTP API
(the same path the React frontend uses). All API tests are in `tests/Feature/PersonApiTest.php`,
grouped with `describe()` per action (`index`, `store`, `show`, `update`, `destroy`).
The `NoParentCycle` rule is used only by this endpoint, so it is tested through it rather than
with a separate rule test.

- A person cannot be their own parent (`422`, dedicated message).
- A parent change that would create a cycle is rejected (`422`), both for a direct child and for a
  descendant several generations down. No false positives: moving a person to another branch and
  clearing the parent are allowed.
- Deleting a person keeps their children and sets their `parent_id` to `null`; grandchildren keep
  their own parent.
- Validation messages: required names, name length, birth year (not in the future, at least 1,
  integer; time is frozen with `travelTo`), parent must exist.
- CRUD responses and status codes (`200`, `201`, `204`, `404`, `422`) and the response shape,
  including names with quotes and diacritics.
- On every rejected request the database stays unchanged.

---

## Larastan (static analysis)

```bash
composer analyse
# or
vendor/bin/phpstan analyse --memory-limit=1G
```

- Larastan is PHPStan with Laravel awareness (Eloquent models, facades, relations, container).
- **Analysed paths:** `app/`, `database/`, `routes/`.
- **Level 6** (out of 0 to 10): catches wrong and missing types on parameters and return values,
  matching the project rule of explicit types everywhere, without the noise of the strictest levels.
- Tests are not analysed: Pest closures use a dynamically bound `$this`, which produces false positives.

---

## Laravel Pint (code style)

```bash
composer lint          # fix style in place
composer lint:check    # only report (used by composer check)
vendor/bin/pint --dirty   # only files with uncommitted changes
```

- Uses Pint's default **Laravel preset**, so no `pint.json` is needed.
- Formatting is automatic; style is never discussed in review.
