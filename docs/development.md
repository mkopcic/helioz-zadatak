# 🛠️ Development resources

Tools used while developing this project. All of them are **dev dependencies** (`require-dev`):
`composer install` installs them, `composer install --no-dev` leaves them out, and none of them is
needed for the application itself to work.

| Tool | Where | Purpose |
| ---- | ----- | ------- |
| 🤖 [Laravel Boost](https://github.com/laravel/boost) | MCP server (`php artisan boost:mcp`) | Gives the AI assistant project context: version-specific docs, database schema, logs, errors |
| 🐞 [Laravel Debugbar](https://github.com/fruitcake/laravel-debugbar) | Bar at the bottom of every HTML page | Queries, timing, memory, requests (including the React app's `fetch` calls to the API) |
| 📜 [Log Viewer](https://github.com/opcodesio/log-viewer) | `/log-viewer` | Browse and search `storage/logs` in the browser |
| 📘 [Scramble](https://scramble.dedoc.co) | `/docs/api` (UI), `/docs/api.json` (OpenAPI) | API documentation generated from the code, with "Try it" |

📦 Versions: [dependencies.md](dependencies.md).

---

## 🤖 Laravel Boost

Boost connects the AI coding assistant (Claude Code) to this Laravel application.

- 🔌 **MCP server:** registered in `.mcp.json` (`php artisan boost:mcp`). Tools used during development:
  - `search-docs`: documentation for the exact installed versions (Laravel 13, Pest 5, …), used before
    writing code that depends on a framework API;
  - `database-schema` / `database-query`: inspect tables and run read-only queries;
  - `last-error`, `read-log-entries`, `browser-logs`: errors from the backend and the browser.
- 📏 **Guidelines:** `CLAUDE.md` / `AGENTS.md` hold the project rules the assistant follows
  (conventions, Pint, Pest, `make:` commands).
- 🧠 **Skills:** task-specific instructions in `.claude/skills/` (configured in `boost.json`),
  for example `laravel-best-practices` and `testing-best-practices`.
- 🔄 Refresh guidelines and skills after updating packages: `php artisan boost:update`.

## 🐞 Laravel Debugbar

`fruitcake/laravel-debugbar` (the successor of `barryvdh/laravel-debugbar`).

- ✅ **Enabled when `APP_DEBUG=true`** (the default in `.env.example`). To turn it off while keeping
  debug mode, set `DEBUGBAR_ENABLED=false` in `.env`.
- Injected into HTML pages only (the React app on `/`, `/docs/api`); JSON responses from `/api/*`
  are not changed. The React app's API requests are captured as AJAX requests in the bar, so the
  queries behind each `GET /api/people` or cycle check can be inspected from the UI.
- It is not active in tests or console commands.

## 📜 Log Viewer

`opcodesio/log-viewer`, available at **`/log-viewer`**.

- Reads the files in `storage/logs` (`laravel.log` by default), including the API request lines and the
  activity lines described below.
- 🔓 Open locally, with no gate configured (authentication is out of scope for this task). In the
  `production` environment the package answers `403` until a `viewLogViewer` gate is defined
  (`require_auth_in_production`), and as a dev dependency it is not installed there at all with
  `composer install --no-dev`. See [security.md](security.md).
- 🎨 Front-end assets are published to `public/vendor/log-viewer` and committed. After updating the
  package, republish them: `php artisan log-viewer:publish`.

## 📘 Scramble (API documentation)

`dedoc/scramble`, available at **`/docs/api`**.

- The documentation is generated from the code, with no annotations: routes in `routes/api.php`,
  validation rules in `PersonRequest`, the response shape in `PersonResource`, and the PHPDoc of
  `PersonController` (first line = endpoint title, the rest = description).
- ✏️ The intro text on the docs home page is in `config/scramble.php` (`info.description`).
- ⚠️ **Try it** sends real requests to the local API, so it changes the development database.
- 🔒 Access: only in the `local` environment (Scramble's default `RestrictedDocsAccess` middleware).
- 📤 The OpenAPI document can be exported to `api.json` with `php artisan scramble:export`.

---

## 👀 Following what the application does

The activity log and the API request log are part of the application (not dev tools); the README
section "📝 Activity log and API logging" describes them. During development they can be followed with
the tools above:

| What | How |
| ---- | --- |
| 📜 Every API request (method, path, status, duration; validation errors on `422`) | `/log-viewer`, `php artisan pail`, or `storage/logs/laravel.log` |
| 📝 Every change to a person (`created`, `updated`, `moved`, `deleted`) | The same log lines (`Activity: …`), and the `activity_log` table |
| 🗄️ The `activity_log` table | Boost `database-query`, or `php artisan tinker --execute 'dump(Spatie\Activitylog\Models\Activity::latest("id")->take(5)->pluck("description")->all())'` |
| 🐞 The queries behind a request | Debugbar on `/` (the React app's API calls appear as AJAX requests) |

🧹 **Activity log retention:** `activitylog:clean --force` runs daily from the scheduler (`routes/console.php`)
and removes entries older than 365 days (`config/activitylog.php`). Locally the scheduler runs only while
`php artisan schedule:work` is open; `php artisan schedule:list` shows the task, and the command can also be
run by hand.

📈 **Many people:** `php artisan db:seed --class=LargeFamilySeeder` adds 1,000 generated people (40 families,
up to 9 generations, same data on every run) on top of the sample family, without activity log entries.
Useful for the list, the tree, the Mermaid diagram and the queries in Debugbar.
`php artisan migrate:fresh --seed` returns to the sample family.
