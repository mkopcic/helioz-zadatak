# 🌳 Genealogy app (Helioz technical task)

A small genealogy application: manage **people** and see their family relationships.
Laravel JSON API + React frontend in a single Laravel project, SQLite database.

> ✅ **Status:** every requirement of the task is implemented, including the Mermaid nice-to-have and
> automated backend tests. What is left out and why is listed under **⏱️ Time spent and unfinished work**.

The sample family from `php artisan migrate --seed`, as a list and as a family tree (indented hierarchy and
Mermaid diagram):

<p>
  <img src="docs/images/people-list.png" alt="People list with name, birth year, parent, and edit and delete actions" width="49%">
  <img src="docs/images/family-tree.png" alt="Family tree as an indented hierarchy and as a Mermaid diagram" width="49%">
</p>

🧭 **Where to look first:**

| What | Where |
| ---- | ----- |
| 🔁 No self-parent, no cycles | [`app/Rules/NoParentCycle.php`](app/Rules/NoParentCycle.php) |
| 🧾 Validation | [`app/Http/Requests/PersonRequest.php`](app/Http/Requests/PersonRequest.php) |
| 🧬 Children kept on delete (`ON DELETE SET NULL`) | [`database/migrations/2026_12_08_091333_create_people_table.php`](database/migrations/2026_12_08_091333_create_people_table.php) |
| 🧪 Tests for the rules and the API | [`tests/Feature/PersonApiTest.php`](tests/Feature/PersonApiTest.php) |
| 🌳 Tree and Mermaid diagram from the list | [`resources/js/family.js`](resources/js/family.js) |
| ⚖️ Why it is built this way | The **Assumptions and trade-offs** section below |

---

## 🧱 Stack

| Layer           | Choice |
| --------------- | ------ |
| ⚙️ Backend      | Laravel 13, PHP 8.4 (all versions: [docs/dependencies.md](docs/dependencies.md)) |
| 🔌 API          | `Route::apiResource('people', …)` → JSON on `/api/people` |
| 🗄️ Database     | SQLite (migrations + seeder with a sample multi-generation family) |
| ⚛️ Frontend     | React via Vite (`@vitejs/plugin-react`), served by the same Laravel app |
| 🌳 Tree         | Indented hierarchy + Mermaid diagram (nice-to-have) |
| 📝 Activity log | `spatie/laravel-activitylog` + every API request in `laravel.log` |
| 🧪 Quality      | Pest tests, Larastan (static analysis), Laravel Pint (code style), see [docs/testing.md](docs/testing.md) |
| 🔐 Security     | Rate limiting (60 requests/min per IP), validation, mass-assignment guard; what is missing without auth: [docs/security.md](docs/security.md) |
| 📘 API docs     | Scramble: generated from the code, at `/docs/api` with "Try it" |
| 🛠️ Dev tools    | Laravel Boost (MCP), Laravel Debugbar, Log Viewer, see [docs/development.md](docs/development.md) |

---

## 🚀 Running the project

Requirements: PHP 8.3+, Composer, Node.js 22+ and npm. Exact versions: [docs/dependencies.md](docs/dependencies.md).

```bash
composer install
cp .env.example .env            # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed      # offers to create database/database.sqlite if missing; seeds a sample family
npm install
```

Then run the backend and the frontend dev server (two terminals):

```bash
php artisan serve               # http://localhost:8000
npm run dev                     # Vite dev server for React
```

Open http://localhost:8000.

| URL               | What |
| ----------------- | ---- |
| 🏠 `/`            | The React app (people list, form, family tree) |
| 🔌 `/api/people`  | The JSON API |
| 📘 `/docs/api`    | API documentation with "Try it" (local environment only) |
| 📜 `/log-viewer`  | Application logs, including the API and activity log lines |

🐞 With `APP_DEBUG=true` the Laravel Debugbar is shown at the bottom of HTML pages. Details on the
development tools: [docs/development.md](docs/development.md).

💡 On **Laragon** the app is also available at `http://helioz-zadatak.test` without `php artisan serve`;
set `APP_URL` in `.env` accordingly. `npm run dev` is still needed (or `npm run build` once).

🧪 Tests, static analysis and code style:

```bash
composer check        # Pint (style check) + Larastan + Pest
```

Details on each tool and what is tested: [docs/testing.md](docs/testing.md).

📈 To see the app with many people (1,000 generated people in 40 families, up to 9 generations deep), add
them on top of the sample family:

```bash
php artisan db:seed --class=LargeFamilySeeder    # php artisan migrate:fresh --seed returns to the sample family
```

---

## 🔌 API

Base URL: `/api/people`. Interactive documentation, generated from the routes, the Form Request and
the API Resource: `/docs/api`.

| Method      | Endpoint            | Description     | Success |
| ----------- | ------------------- | --------------- | ------- |
| `GET`       | `/api/people`       | List all people | 200     |
| `POST`      | `/api/people`       | Create a person | 201     |
| `GET`       | `/api/people/{id}`  | Show a person   | 200     |
| `PUT/PATCH` | `/api/people/{id}`  | Update a person | 200     |
| `DELETE`    | `/api/people/{id}`  | Delete a person | 204     |

⚠️ Errors: `404` for a missing person, `422` with Laravel's standard `errors` object for validation failures,
`429` when a client sends more than 60 requests per minute (`Retry-After` says when to try again).

### 👤 Person

| Field        | Rules |
| ------------ | ----- |
| `first_name` | required, string, max 100 characters |
| `last_name`  | required, string, max 100 characters |
| `birth_year` | optional, integer, from 1 to the current year |
| `parent_id`  | optional, must reference an existing person, not self, no cycle |

`PUT` and `PATCH` use the same rules (one Form Request for store and update), so an update sends the
whole person, as the form does.

Example response (`GET /api/people/9`):

```json
{ "data": { "id": 9, "first_name": "Matej \"Mate\"", "last_name": "Horvat", "birth_year": 2010, "parent_id": 8 } }
```

### 🛡️ Data-integrity rules

- 🚫 **Not your own parent:** rejected with a dedicated validation message.
- 🔁 **No cycles:** on update, one recursive query (`WITH RECURSIVE`) collects every ancestor of the
  proposed parent; if the person being edited is among them, the request is rejected with `422`
  (rule class `App\Rules\NoParentCycle`, used by `PersonRequest`).
  On create a cycle is impossible (a new person has no descendants), so only existence is checked.
- 🧒 **Delete keeps children:** `parent_id` is a foreign key with `ON DELETE SET NULL`
  (`nullOnDelete()`), so children stay and their parent reference is cleared by the database itself.

---

## 📝 Activity log and API logging

Every change to a person and every API request is recorded. This goes beyond the task, to show what
happens in the application and on the API.

**📋 Activity log** ([spatie/laravel-activitylog](https://github.com/spatie/laravel-activitylog), table `activity_log`, log name `people`):

| Event     | When | Description example |
| --------- | ---- | ------------------- |
| `created` | A person is added | `Created Ana Horvat (1950)` |
| `updated` | Name or birth year changed | `Updated Ivana Horvat (1950)` |
| `moved`   | The parent changed | `Moved Ana Horvat (1950) from Josip Horvat (1922) to Nikola Babić` |
| `deleted` | A person is deleted | `Deleted Josip Horvat (1922)` |

- Each activity stores the changed fields with old and new values (`attribute_changes`), and where the
  change came from (`properties.source`: `api` with method, path and IP, or `console`).
- 🧒 A delete also stores `children_kept_without_parent`: the database clears the children's `parent_id`
  (`ON DELETE SET NULL`) without Eloquent events, so this is the only record of it.
- The model logs itself (`LogsActivity` on `Person`), so changes from anywhere (API, tinker, jobs) are
  recorded. The sample family from the seeder is not (seeding runs without model events).
- Rejected requests change nothing, so they create no activity; they appear in the API log below.

**📜 Application log** (`storage/logs/laravel.log`, also in `/log-viewer` or with `php artisan pail`):

- `App\Services\ActivityLogService` stores every activity and writes the same line to `laravel.log`
  (registered as the package's `log_activity` action, so no activity bypasses it).
- `App\Http\Middleware\LogApiRequests` writes one line per API request: method, path, status and
  duration. `INFO` for success, `WARNING` for `4xx` (a `422` includes the validation errors, so a
  rejected cycle is visible), `ERROR` for `5xx`.

```text
local.INFO: Activity: Moved Log Test (1990) from no parent to Nikola Babić (1930) {"log":"people","event":"moved","subject":"Person#20","changes":{"attributes":{"parent_id":11},"old":{"parent_id":null}},"properties":{"source":{"type":"api","method":"PUT","path":"api/people/20","ip":"127.0.0.1"}}}
local.INFO: API PUT /api/people/20 200 {"status":200,"duration_ms":26.3,"ip":"127.0.0.1"}
```

---

## 🖥️ Frontend

- 📋 List of all people, add / edit form with a parent selector, delete with confirmation in a native
  `<dialog>` that says how many children will be kept without a parent (focus trap, Esc and an inert page
  come from the browser; focus returns to the Delete button).
- ⚠️ Validation errors from the API are shown next to the fields (linked with `aria-describedby`), and focus
  moves to the first invalid field. Loading, refreshing, empty and failure states are shown (with
  "Try again" when the list cannot be loaded); `404` and `429` get their own messages.
- 🔢 The birth year is sent as typed, so a typo such as `19x0` comes back as a validation error instead of
  being silently dropped (a `type="number"` input would turn it into an empty value).
- 🧹 Deleting someone who was already deleted elsewhere (`404`) counts as done: the list is simply reloaded.
- 📱 Basic styling only (the task puts advanced styling out of scope): one accent colour, shared button and
  input styles, visible keyboard focus, no horizontal scrolling on a phone.
- 🎯 The parent selector excludes the person being edited and all of their descendants
  (a UX aid only; the backend is the source of truth).
- 🌳 **List / Family tree switch.** The tree is built on the client from `GET /api/people` (map by
  `parent_id`, roots are people without a parent, siblings oldest first). The list is refetched after
  every create / update / delete, so the tree always reflects current data. Each node shows name and
  birth year when available.
- 📊 **Mermaid diagram** below the indented tree: nodes keyed by ID (`p1["Ana Horvat (1950)"]`). Characters
  that could break the syntax or inject markup (`` " # < > & ` ``) are turned into Mermaid entity codes,
  and Mermaid runs with `securityLevel: 'strict'`. Mermaid is loaded only when the tree is opened.

Code (`resources/js`):

| File                            | Responsibility |
| ------------------------------- | -------------- |
| `api.js`                        | `fetch` wrapper: JSON, `ApiError` with status and validation errors |
| `usePeople.js`                  | Loads the list, `reload()` after every change, aborts stale requests |
| `family.js`                     | Pure helpers: label, tree building, descendants, Mermaid definition |
| `components/App.jsx`            | Layout, list / tree switch, delete flow |
| `components/PeopleTable.jsx`    | The list |
| `components/PersonForm.jsx`     | Add / edit form with server-side validation errors |
| `components/ConfirmDialog.jsx`  | Delete confirmation (native `<dialog>`) |
| `components/FamilyTree.jsx`     | Indented hierarchy |
| `components/MermaidDiagram.jsx` | Mermaid diagram |

---

## ⚖️ Assumptions and trade-offs

- 🔓 **No starter kit, no auth.** The task explicitly excludes authentication; a starter kit would add
  auth, Inertia and a lot of code unrelated to the task.
- 📦 **One project instead of two.** React is bundled by Vite inside the Laravel app and calls the API with
  `fetch` from the same origin: no CORS setup, one command set to run, simpler review.
- 🗄️ **SQLite.** Ships with Laravel, zero setup for the reviewer, enforces foreign keys, enough for this scope.
- 🌳 **Tree built on the client.** The full list is needed for the table anyway; a separate tree endpoint
  would duplicate data. At a much larger scale this would move to the server (or a recursive CTE).
- 📄 **No pagination or search** (out of scope), so `GET /api/people` returns everything.
- 🔢 **No API version in the URL** (`/api/people`, not `/api/v1/people`). The only client is the React app
  in the same repository, deployed together with the API, so a breaking change updates both at once.
  A `v1` prefix becomes worth it with the first external client (a mobile app, a partner integration).
- 📇 **No index on the names yet, measured on purpose.** An index on `(last_name, first_name, id)` matches
  the list's sort order, so it looks like an obvious win. Measured on 102,000 people in SQLite, it made the
  full list (today's API) twice as slow, 187 → 373 ms, because reading every row through the index costs
  more than one sort. It only pays off with pagination: the first page went from 13.27 to 0.14 ms and a
  cursor page from 20.26 to 0.15 ms. So the index belongs in the same change as pagination, not before it.
- 🔀 **Concurrent edits:** two simultaneous updates could each pass the cycle check and together form a
  cycle. A transaction with row locks would prevent it; it is a conscious omission for this scope.
- 🔁 **Cycle check in one recursive query** instead of one query per generation. Measured on 102,000 people
  with a line of 2,000 generations: 1,999 queries and 129 ms before, 1 query and 1.9 ms after. Real
  families are about 10 generations deep, where the gain is small, but the cost no longer grows with
  depth (a test checks that 2 and 20 generations take the same number of queries). `UNION` drops rows
  already seen, so the query also ends on corrupt data that already contains a cycle (tested). The
  query builder has no CTE support, so this is the one SQL string in the app, with bound values; it runs
  on SQLite, MySQL 8, MariaDB and PostgreSQL.
- 🏛️ **Thin resource controller, no Action or Service classes for CRUD.** Each controller method is one to
  three lines: validation lives in the Form Request and the `NoParentCycle` rule, and "delete keeps
  children" in the foreign key. Single-action (invokable) classes such as `MovePerson` pay off when an
  operation is reused from several entry points (API, console command, queued job) or grows its own logic.
  The first candidate here would be a parent change with a transaction and row locks (see concurrent
  edits above). The one service that exists, `ActivityLogService`, is there because the activity-log
  package needs a class to plug in.
- 📬 **No queues, custom events, observers or notifications, on purpose.**
  - **Notifications** need a recipient, and without users there is none. With users they would be a
    queued `Notification` (for example "a person in your family was deleted").
  - **Queued writes** (to survive a database outage) would break the contract the app depends on: the API
    could only answer "accepted" (`202`), with no `422` for a cycle and no id for the new person.
    A `database` queue would also live in the database that is down. Queues belong to slow or external
    work: exporting a large tree, importing a GEDCOM file, sending mail.
  - **Events and observers** pay off when one change needs several independent reactions. Today there is
    one (the activity log), and it already runs on Eloquent model events: `LogsActivity` and the
    `deleting` hook in `Person::booted()`. A separate observer or event/listener pair would only move that
    code further from the model.
- 🔁 **Idempotency.** `GET`, `PUT`/`PATCH` and `DELETE` are idempotent by design; `POST` is not. The form
  disables **Save** while a request runs, so a double click does not create two people. An
  `Idempotency-Key` header for client retries is described, not built: [docs/security.md](docs/security.md).
- 🚦 **Rate limiting despite no auth.** A public API that writes to a database should not accept unlimited
  requests; 60 per minute per IP is invisible to a person using the app and stops a script.
- 🛡️ **Integrity in the database where possible:** "delete keeps children" is the foreign key's
  `ON DELETE SET NULL`, not application code, so it also holds for deletes outside the API. `parent_id` has
  its own index (SQLite, unlike MySQL, does not index foreign keys), so finding children and clearing them
  on delete do not scan the table. It is a separate migration because the create migration was already
  published.
- 🧷 **Eloquent strict mode outside production** (`Model::shouldBeStrict()`): lazy loading (N+1), attributes
  that are not fillable and attributes that were not selected throw instead of failing silently.
- 📏 **Validation limits** that the task leaves open: names up to 100 characters (leading and trailing spaces
  are trimmed, so a name of only spaces counts as missing), birth year from 1 to the current year.
  A full update is required (`PUT` and `PATCH` share the Form Request).
- 📅 **Birth years are not checked against each other** (a parent may have a later birth year than their
  child). Genealogy years are often estimates, and the check would have to run in both directions (when a
  parent's year changes, against all their children). It is a candidate rule, not an obvious one.
- 🔤 **Sorting with diacritics:** the list is sorted by the database. SQLite compares bytes, so names starting
  with `Đ`, `Š` or `Ž` come after `Z`. MySQL or PostgreSQL with a Croatian collation sorts them correctly;
  a workaround for SQLite is not worth the code here.
- ⚛️ **No React router, no data-fetching library.** One screen with a list / tree switch; plain `fetch` and
  a refetch after every change keep the list, the tree and the diagram consistent at the cost of one
  extra request.
- 👁️ **Tree and diagram are read-only;** editing happens in the list. Siblings are ordered oldest first,
  unknown birth years last.
- 🌱 **Deterministic seeder** (hand-written family, not random data), so every reviewer sees the same tree,
  including names with diacritics, quotes, an apostrophe and parentheses.
- 📝 **Activity log:** a production dependency (part of the application). There are no users, so no
  "causer" is recorded, only the source (API with IP, or console). The log is not shown in the React app;
  it is read in `laravel.log` / `/log-viewer` and in the `activity_log` table. Entries older than 365 days
  are removed by `activitylog:clean`, scheduled daily in `routes/console.php` (it runs where the scheduler
  runs: `php artisan schedule:work` locally, a cron entry for `schedule:run` in production).
- 🛠️ **Development tools are dev dependencies** (Debugbar, Log Viewer, Scramble), so `composer install --no-dev`
  leaves them out. Locally they are open, matching the task's scope; Scramble serves docs only in the `local`
  environment and Log Viewer answers `403` in production until a gate is defined.

---

## 👪 Extending the model to two parents

Replace the `parent_id` column with a pivot table `person_parent (child_id, parent_id)` with a unique
pair and validation of at most two parents per child (optionally with a role such as mother/father).
The cycle check becomes a graph traversal over all ancestors through both parents instead of a single
chain. The structure stops being a tree and becomes a directed acyclic graph: Mermaid draws it naturally,
while an indented hierarchy would have to show a person under each parent (or pick one primary parent).

---

## ⏱️ Time spent and unfinished work

Taken from the git history and the session logs (8 December 2026, local time):

| Time | Work | Duration |
| ---- | ---- | -------- |
| 09:37–10:12 | Project setup: Laravel skeleton, Pest, Larastan, Laravel Boost, public repository (commit `69fbaf4`) | ~35 min |
| 10:12–10:34 | The task: steps 1–7 below, plus Scramble, Debugbar and Log Viewer (commit `25292e2`) | ~22 min |
| 10:36–11:56 | Activity log, API request logging, documentation (commit `e5ec58c`); includes a break of about 70 minutes, not counted | ~10 min |
| 12:00–12:20 | Review: rate limiting, [docs/security.md](docs/security.md), edge cases with tests, basic UI pass, documentation | ~20 min |
| 12:20–12:40 | Database review: cycle check in one recursive query, a seeder with 1,000 people, a name index measured and left out, daily activity log cleanup, tests and documentation | ~20 min |
| 12:40–14:00 | Final pass before sending: rate limiting in the API documentation, README notes (queues and events, frontend test plan, API versioning, where to look first), screenshots, a check from a fresh clone | ~80 min |

- ⏱️ **Time spent:** about 3 hours of work in total, so over the 2-hour box. Everything the task asks
  for was finished at 10:34, about an hour in (35 minutes of project setup and 22 minutes for the task);
  all the work after that is extras, review and documentation. The task itself took about
  22 minutes because the decisions (data model, integrity rules, order of work, two-parent design) were written down
  before that phase and the code was written by an AI assistant from them (see "Use of AI assistance").
  Reading the task and preparing those decisions happened before 09:37 and is not in the git history.
- 🗺️ **Order of work** (by priority, so that whatever did not fit would be the least important part):
  backend with the integrity rules → factory and seeder → tests for the rules → React flow → indented
  tree → Mermaid → README. All steps were finished. Extras afterwards: development tools (Debugbar,
  Log Viewer, Scramble), the activity log with API logging, rate limiting, a review pass for edge cases,
  a database review (recursive cycle check, activity log retention), and a final pass before sending
  (API documentation, README explanations, screenshots).

Not done, consciously:

- 🧪 **No frontend automated tests.** The React flow was checked by hand in the browser (validation errors
  and focus, create, edit with the filtered parent selector, delete with children kept, Esc and Cancel in
  the dialog, tree and diagram refresh, a hostile name in the Mermaid diagram, a 375 px wide screen).
  The backend, where data integrity lives, is covered by 50 Pest tests, almost all through the HTTP API
  (rules, validation and edge cases, CRUD, rate limiting, activity log and API logging).
  Next step: **Vitest** for the pure functions in `resources/js/family.js`, which hold the frontend logic
  and need no browser: `buildFamilyTree`, `toMermaid` with `escapeMermaidLabel`, and
  `selfAndDescendantIds` (which people are hidden from the parent selector). Then **React Testing
  Library** for the form (field errors from a `422`, focus on the first invalid field) and the delete
  dialog (confirm, cancel, Esc).
- 🔀 **No locking for concurrent edits** (see Assumptions and trade-offs).
- 🔓 **No authentication or authorization** (out of scope). The plan (Sanctum SPA cookies, ownership, scoped
  queries, policy, isolation tests) is in [docs/security.md](docs/security.md), with soft deletes and the
  `Idempotency-Key` header.
- 👁️ **No editing from the tree or the diagram** (read-only views; interactive diagram editing is out of scope).

---

## 🤖 Use of AI assistance

Developed with Claude Code, with **Laravel Boost** and its **MCP server** giving the assistant access to
the project context (routes, database schema, logs, version-specific Laravel documentation).

How the work was split:

- 👤 **My part:** the architecture and technical decisions (one project, no starter kit, SQLite, cycle check
  as a rule class, tree built on the client, delete via `ON DELETE SET NULL`, the two-parent design,
  the activity log and API logging), the order of work, and a review after every step. Where the
  assistant's guidelines and my decisions differed (for example the test file layout), it had to ask me
  instead of choosing.
- 🤖 **The assistant's part:** writing the code step by step from those decisions (files generated with
  `php artisan make:`), checking Laravel 13 APIs with Boost's `search-docs` before using them, writing
  the Pest tests, and running `composer check` (Pint, Larastan, Pest) after every step.
- 🔍 **Verification:** besides the test suite, the cycle tests were checked to fail when the rule is removed
  from the Form Request, the React flow was exercised in a browser (including a deliberately hostile
  name to test the Mermaid escaping), and the activity and API log lines were checked in `laravel.log`.

All code has been reviewed and I can explain every part of it.
