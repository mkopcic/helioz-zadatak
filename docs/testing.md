# 🧪 Testing and code quality

Three tools keep the backend honest. All are dev dependencies installed by `composer install`;
nothing extra needs to be set up.

| Tool | Purpose | Config |
| ---- | ------- | ------ |
| 🧪 [Pest](https://pestphp.com) 5 | Automated tests | `tests/Pest.php`, `phpunit.xml` |
| 🔍 [Larastan](https://github.com/larastan/larastan) 3 (PHPStan) | Static analysis | `phpstan.neon` |
| 🎨 [Laravel Pint](https://laravel.com/docs/pint) | Code style (formatter) | Laravel preset, no `pint.json` |

## ⚡ Quick reference

```bash
composer check        # everything below, in order: style check, static analysis, tests
composer test         # Pest test suite
composer analyse      # Larastan / PHPStan
composer lint         # Pint: fix code style
composer lint:check   # Pint: report style issues without changing files
```

✅ `composer check` is the one command to run before committing.

---

## 🧪 Pest (tests)

```bash
php artisan test                         # whole suite
php artisan test --filter="own parent"
php artisan test tests/Feature/PersonApiTest.php
vendor/bin/pest                          # runner directly, same arguments
```

- **Feature tests** (`tests/Feature`) extend `Tests\TestCase` and use `RefreshDatabase`
  (configured once in `tests/Pest.php`), so every test starts with a fresh, migrated database.
- 🗄️ **Test database:** in-memory SQLite, set in `phpunit.xml` (`DB_DATABASE=:memory:`).
  The development database `database/database.sqlite` is not touched by tests.
- ⚠️ **Never run tests with a cached configuration** (after `php artisan optimize` or `config:cache`). A cached
  config ignores the values in `phpunit.xml`, so the tests run against `.env`, and `RefreshDatabase` wipes
  `database/database.sqlite`. `composer test` and `composer check` run `config:clear` first for this reason;
  after `optimize`, run `php artisan optimize:clear` before `php artisan test`.
- **Unit tests** (`tests/Unit`) are plain Pest tests without the Laravel application. There are none yet:
  every rule is reached through the API, so feature tests cover it.
- New tests: `php artisan make:test --pest PersonApiTest` (add `--unit` for a unit test).

### 📋 What is tested

Everything is tested through the HTTP API, the same path the React frontend uses.

**🛡️ `tests/Feature/PersonApiTest.php`** (32 tests), grouped with `describe()` per action
(`index`, `store`, `show`, `update`, `destroy`). The `NoParentCycle` rule is used only by this endpoint,
so it is tested through it rather than with a separate rule test.

- 🚫 A person cannot be their own parent (`422`, dedicated message).
- 🔁 A parent change that would create a cycle is rejected (`422`), both for a direct child and for a
  descendant several generations down (up to 20). No false positives: moving a person to another branch
  and clearing the parent are allowed.
- 🧮 The cycle check uses the same number of queries for a 2- and a 20-generation line (one recursive
  query, not one per ancestor), and still answers when the data already contains a cycle.
- 🧒 Deleting a person keeps their children and sets their `parent_id` to `null`; grandchildren keep
  their own parent.
- ⚠️ Validation messages: required names, name length, birth year (not in the future, at least 1,
  integer; time is frozen with `travelTo`), parent must exist.
- 🧩 Edge cases: names are trimmed and a name of only spaces counts as missing; values of the wrong type
  (a number or a list as a name, text as a parent); a birth year sent as a numeric string is accepted and
  returned as a number (the React form sends it that way); fields that are not part of a person (`id`,
  `created_at`) are ignored; people with the same name keep a stable order.
- 🔌 CRUD responses and status codes (`200`, `201`, `204`, `404`, `422`) and the response shape,
  including names with quotes and diacritics.
- 🔒 On every rejected request the database stays unchanged.

**📝 `tests/Feature/ActivityLogTest.php`** (10 tests): the activity log and its copy in `laravel.log`.

- `created`, `updated` (only the changed fields, old and new), `moved` (names the old and the new
  parent) and `deleted` (with `children_kept_without_parent`).
- The source of a change: `api` with method and path, or `console`.
- A rejected update records nothing; the seeded sample family records nothing.
- Every activity is also written to the application log (`Log::spy()`).
- 🧹 Retention: `activitylog:clean --force` is scheduled daily, and it removes entries older than 365 days
  while keeping newer ones (time moved with `travel`).

**📜 `tests/Feature/LogApiRequestsTest.php`** (3 tests): one log line per API request.

- `INFO` with status and duration for a successful request.
- `WARNING` with the validation errors for a rejected cycle (`422`).
- `WARNING` for a missing person (`404`, logged even though route model binding fails first).

**🚦 `tests/Feature/ApiRateLimitTest.php`** (4 tests): the `throttle:api` limit, 60 requests per minute per IP.

- `X-RateLimit-Limit` and `X-RateLimit-Remaining` headers on a normal response.
- The 61st request in a minute gets `429` with `Retry-After`, and is logged as a `WARNING`.
- The limit is counted per client IP; another IP is not affected.
- Requests are accepted again after a minute (time moved with `travel()`).

**🏠 `tests/Feature/ExampleTest.php`**: the React page on `/` loads (with `withoutVite()`, so the test
does not need a frontend build).

🧩 The frontend has no automated tests; the React flow was checked by hand in the browser
(see the README, "Time spent and unfinished work").

---

## 🔍 Larastan (static analysis)

```bash
composer analyse
# or
vendor/bin/phpstan analyse --memory-limit=1G
```

- Larastan is PHPStan with Laravel awareness (Eloquent models, facades, relations, container).
- 📂 **Analysed paths:** `app/`, `database/`, `routes/`.
- 📊 **Level 6** (out of 0 to 10): catches wrong and missing types on parameters and return values,
  matching the project rule of explicit types everywhere, without the noise of the strictest levels.
- Tests are not analysed: Pest closures use a dynamically bound `$this`, which produces false positives.

💡 An editor extension (for example PHPStan in VS Code) may show errors from an older version of a file
until it analyses the file again: save the file or reload the window. `composer analyse` is the source
of truth.

---

## 🎨 Laravel Pint (code style)

```bash
composer lint          # fix style in place
composer lint:check    # only report (used by composer check)
vendor/bin/pint --dirty   # only files with uncommitted changes
```

- Uses Pint's default **Laravel preset**, so no `pint.json` is needed.
- Formatting is automatic; style is never discussed in review.
