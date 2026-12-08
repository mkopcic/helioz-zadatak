# 🌳 Genealogy app (Helioz technical task)

A small genealogy application: manage **people** and see their family relationships.
Laravel JSON API + React frontend in a single Laravel project, SQLite database.

> ✅ **Status:** every requirement of the task is implemented, including the Mermaid nice-to-have and
> automated backend tests. What is left out and why is listed under **⏱️ Time spent and unfinished work**.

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

⚠️ Errors: `404` for a missing person, `422` with Laravel's standard `errors` object for validation failures.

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
- 🔁 **No cycles:** on update, the API walks up the ancestor chain from the proposed parent;
  if it reaches the person being edited, the request is rejected with `422`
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

- 📋 List of all people, add / edit form with a parent selector, delete with confirmation
  (the confirmation says how many children will be kept without a parent).
- ⚠️ Validation errors from the API are shown next to the fields; loading, refreshing, empty and failure
  states are shown (with "Try again" when the list cannot be loaded).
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
- 🔀 **Concurrent edits:** two simultaneous updates could each pass the cycle check and together form a
  cycle. A transaction with row locks would prevent it; it is a conscious omission for this scope.
- 🔁 **Cycle check walks the ancestor chain** with one query per generation. Family trees are shallow,
  so this is clear and fast enough; a recursive CTE would do it in one query at a larger scale.
  The walk also stops on an id it has already seen, so corrupt data cannot loop forever.
- 🛡️ **Integrity in the database where possible:** "delete keeps children" is the foreign key's
  `ON DELETE SET NULL`, not application code, so it also holds for deletes outside the API.
- 📏 **Validation limits** that the task leaves open: names up to 100 characters, birth year from 1 to the
  current year. A full update is required (`PUT` and `PATCH` share the Form Request).
- ⚛️ **No React router, no data-fetching library.** One screen with a list / tree switch; plain `fetch` and
  a refetch after every change keep the list, the tree and the diagram consistent at the cost of one
  extra request.
- 👁️ **Tree and diagram are read-only;** editing happens in the list. Siblings are ordered oldest first,
  unknown birth years last.
- 🌱 **Deterministic seeder** (hand-written family, not random data), so every reviewer sees the same tree,
  including names with diacritics, quotes, an apostrophe and parentheses.
- 📝 **Activity log:** a production dependency (part of the application). There are no users, so no
  "causer" is recorded, only the source (API with IP, or console). The log is not shown in the React app;
  it is read in `laravel.log` / `/log-viewer` and in the `activity_log` table. Old entries can be removed
  with `php artisan activitylog:clean` (365 days by default).
- 🛠️ **Development tools are dev dependencies** (Debugbar, Log Viewer, Scramble). Log Viewer and the API docs
  have no authentication, matching the task's scope; Scramble only serves docs in the `local` environment.

---

## 👪 Extending the model to two parents

Replace the `parent_id` column with a pivot table `person_parent (child_id, parent_id)` with a unique
pair and validation of at most two parents per child (optionally with a role such as mother/father).
The cycle check becomes a graph traversal over all ancestors through both parents instead of a single
chain. The structure stops being a tree and becomes a directed acyclic graph: Mermaid draws it naturally,
while an indented hierarchy would have to show a person under each parent (or pick one primary parent).

---

## ⏱️ Time spent and unfinished work

- ⏱️ **Time spent:** _TODO: fill in the actual time._
- 🗺️ **Order of work** (by priority, so that whatever did not fit would be the least important part):
  backend with the integrity rules → factory and seeder → tests for the rules → React flow → indented
  tree → Mermaid → README. All steps were finished. Extras afterwards: development tools (Debugbar,
  Log Viewer, Scramble) and the activity log with API logging.

Not done, consciously:

- 🧪 **No frontend automated tests.** The React flow was checked by hand in the browser (validation errors,
  create, edit with the filtered parent selector, delete with children kept, tree and diagram refresh,
  a hostile name in the Mermaid diagram). The backend, where data integrity lives, is covered by
  33 Pest tests through the HTTP API (rules, validation, CRUD, activity log and API logging).
- 🔀 **No locking for concurrent edits** (see Assumptions and trade-offs).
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
