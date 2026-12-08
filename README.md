# Genealogy app (Helioz technical task)

A small genealogy application: manage **people** and see their family relationships.
Laravel JSON API + React frontend in a single Laravel project, SQLite database.

> **Status:** work in progress. Sections marked _TBD_ are filled in at the end of the 2-hour time box.

---

## Stack

| Layer    | Choice                                                         |
| -------- | -------------------------------------------------------------- |
| Backend  | Laravel 13, PHP 8.4 (all versions: [docs/dependencies.md](docs/dependencies.md)) |
| API      | `Route::apiResource('people', …)` → JSON on `/api/people`      |
| Database | SQLite (migrations + seeder with a sample multi-generation family) |
| Frontend | React via Vite (`@vitejs/plugin-react`), served by the same Laravel app |
| Tree     | Indented hierarchy + Mermaid diagram (nice-to-have)            |
| Quality  | Pest tests, Larastan (static analysis), Laravel Pint (code style), see [docs/testing.md](docs/testing.md) |

---

## Running the project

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

On **Laragon** the app is also available at `http://helioz-zadatak.test` without `php artisan serve`;
set `APP_URL` in `.env` accordingly. `npm run dev` is still needed (or `npm run build` once).

Tests, static analysis and code style:

```bash
composer check        # Pint (style check) + Larastan + Pest
```

Details on each tool and what is tested: [docs/testing.md](docs/testing.md).

---

## API

Base URL: `/api/people`

| Method      | Endpoint            | Description                  | Success |
| ----------- | ------------------- | ---------------------------- | ------- |
| `GET`       | `/api/people`       | List all people              | 200     |
| `POST`      | `/api/people`       | Create a person              | 201     |
| `GET`       | `/api/people/{id}`  | Show a person                | 200     |
| `PUT/PATCH` | `/api/people/{id}`  | Update a person              | 200     |
| `DELETE`    | `/api/people/{id}`  | Delete a person              | 204     |

Errors: `404` for a missing person, `422` with Laravel's standard `errors` object for validation failures.

### Person

| Field        | Rules                                                                 |
| ------------ | --------------------------------------------------------------------- |
| `first_name` | required, string, max length                                          |
| `last_name`  | required, string, max length                                          |
| `birth_year` | optional, integer, not in the future                                  |
| `parent_id`  | optional, must reference an existing person, not self, no cycle       |

### Data-integrity rules

- **Not your own parent:** rejected with a dedicated validation message.
- **No cycles:** on update, the API walks up the ancestor chain from the proposed parent;
  if it reaches the person being edited, the request is rejected with `422`.
  On create a cycle is impossible (a new person has no descendants), so only existence is checked.
- **Delete keeps children:** `parent_id` is a foreign key with `ON DELETE SET NULL`
  (`nullOnDelete()`), so children stay and their parent reference is cleared by the database itself.

---

## Frontend

- List of all people, add / edit form with a parent selector, delete with confirmation.
- Validation errors from the API are shown next to the fields; loading and failure states are shown.
- The parent selector excludes the person being edited and all of their descendants
  (a UX aid only; the backend is the source of truth).
- **Family tree view:** built on the client from `GET /api/people` (map by `parent_id`, roots are
  people without a parent). The list is refetched after every create / update / delete, so the tree
  always reflects current data. Each node shows name and birth year when available.
- **Mermaid diagram:** nodes keyed by ID (`p1["Ana Horvat (1950)"]`), names escaped so quotes and
  special characters cannot break the Mermaid syntax.

---

## Assumptions and trade-offs

- **No starter kit, no auth.** The task explicitly excludes authentication; a starter kit would add
  auth, Inertia and a lot of code unrelated to the task.
- **One project instead of two.** React is bundled by Vite inside the Laravel app and calls the API with
  `fetch` from the same origin: no CORS setup, one command set to run, simpler review.
- **SQLite.** Ships with Laravel, zero setup for the reviewer, enforces foreign keys, enough for this scope.
- **Tree built on the client.** The full list is needed for the table anyway; a separate tree endpoint
  would duplicate data. At a much larger scale this would move to the server (or a recursive CTE).
- **No pagination or search** (out of scope), so `GET /api/people` returns everything.
- **Concurrent edits:** two simultaneous updates could each pass the cycle check and together form a
  cycle. A transaction with row locks would prevent it; it is a conscious omission for this scope.
- _TBD: any further assumptions made during implementation._

---

## Extending the model to two parents

Replace the `parent_id` column with a pivot table `person_parent (child_id, parent_id)` with a unique
pair and validation of at most two parents per child (optionally with a role such as mother/father).
The cycle check becomes a graph traversal over all ancestors through both parents instead of a single
chain. The structure stops being a tree and becomes a directed acyclic graph: Mermaid draws it naturally,
while an indented hierarchy would have to show a person under each parent (or pick one primary parent).

---

## Time spent and unfinished work

_TBD: filled in at the end of the time box._

- Time spent: _TBD_
- Unfinished: _TBD_

---

## Use of AI assistance

Developed with Claude Code, with **Laravel Boost** and its **MCP server** giving the assistant access to
the project context (routes, database schema, logs, version-specific Laravel documentation).

_TBD: short description of what AI was used for (e.g. scaffolding, reviewing validation logic, tests)._
All code has been reviewed and I can explain every part of it.
