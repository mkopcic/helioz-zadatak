# Dependencies

Everything the project needs, with the versions it was built and tested with.
Exact versions are locked in `composer.lock` and `package-lock.json`; the constraints below are what
`composer.json` and `package.json` allow.

## Runtime requirements

| Requirement | Version used         | Minimum        | Notes |
| ----------- | -------------------- | -------------- | ----- |
| PHP         | 8.4.12               | 8.3            | Extensions: `pdo_sqlite`, `mbstring`, `openssl` (standard Laravel set) |
| Composer    | 2.10.3               | 2.x            | |
| Node.js     | 22.23.2              | 22             | Pinned in `.nvmrc` and `package.json` (`engines`) |
| npm         | 12.2.0               | ships with Node | |
| SQLite      | 3.49.2 (bundled with PHP) | 3.x       | No database server needed |

Developed on Windows 11 with [Laragon](https://laragon.org/) (PHP, Node and the `helioz-zadatak.test`
virtual host). Laragon is optional; `php artisan serve` works the same.

---

## Backend (Composer)

### Production

| Package             | Version  | Constraint | Purpose |
| ------------------- | -------- | ---------- | ------- |
| `laravel/framework` | 13.45.0  | `^13.17`   | The framework: routing, Eloquent, validation, migrations |
| `laravel/tinker`    | 3.2.0    | `^3.0`     | REPL (`php artisan tinker`), part of the skeleton |

### Development

| Package                        | Version | Constraint | Purpose |
| ------------------------------ | ------- | ---------- | ------- |
| `pestphp/pest`                 | 5.4.0   | `^5.4`     | Test framework, see [testing.md](testing.md) |
| `pestphp/pest-plugin-laravel`  | 5.0.1   | `^5.0`     | Laravel helpers for Pest |
| `larastan/larastan`            | 3.16.0  | `^3.16`    | Static analysis (PHPStan for Laravel), see [testing.md](testing.md) |
| `laravel/pint`                 | 1.32.3  | `^1.27`    | Code style fixer, see [testing.md](testing.md) |
| `laravel/boost`                | 2.11.1  | `^2.11`    | AI development tooling: MCP server, guidelines and skills for the coding assistant |
| `fakerphp/faker`               | 1.24.1  | `^1.23`    | Fake data for factories and seeders |
| `mockery/mockery`              | 1.6.15  | `^1.6`     | Mocking in tests |
| `nunomaduro/collision`         | 8.9.6   | `^8.6`     | Readable CLI error output |
| `laravel/pail`                 | 1.3.0   | `^1.2.5`   | Tail application logs in the terminal |
| `laravel/pao`                  | 1.1.6   | `^1.0.6`   | Agent-optimised output for test and lint tools |
| `fruitcake/laravel-debugbar`   | 4.4.5   | `^4.4`     | Debug bar on HTML pages (queries, timing, AJAX requests), see [development.md](development.md) |
| `opcodesio/log-viewer`         | 3.24.2  | `^3.24`    | Log viewer in the browser at `/log-viewer`, see [development.md](development.md) |
| `dedoc/scramble`               | 0.13.55 | `^0.13.55` | API documentation generated from the code at `/docs/api`, see [development.md](development.md) |

Changes from the Laravel skeleton: PHPUnit replaced by Pest (PHPUnit stays as Pest's own dependency),
Larastan, Laravel Boost, Laravel Debugbar, Log Viewer and Scramble added.

---

## Frontend (npm)

### Production

| Package     | Version | Constraint | Purpose |
| ----------- | ------- | ---------- | ------- |
| `react`     | 19.3.1  | `^19.3.1`  | UI library |
| `react-dom` | 19.3.1  | `^19.3.1`  | React renderer for the browser |
| `mermaid`   | 12.4.1  | `^12.4.1`  | Family tree diagram (nice-to-have from the task) |

### Development

| Package                 | Version | Constraint | Purpose |
| ----------------------- | ------- | ---------- | ------- |
| `vite`                  | 8.4.2   | `^8.0.0`   | Dev server and bundler |
| `laravel-vite-plugin`   | 3.2.1   | `^3.1`     | Connects Vite to Laravel (`@vite` in Blade, hot reload) |
| `@vitejs/plugin-react`  | 6.3.1   | `^6.3.1`   | JSX and React Fast Refresh in Vite |
| `tailwindcss`           | 4.3.5   | `^4.0.0`   | Utility CSS for basic layout, part of the skeleton |
| `@tailwindcss/vite`     | 4.3.5   | `^4.0.0`   | Tailwind integration for Vite |
| `concurrently`          | 10.1.0  | `^10.0.3`  | Runs several dev processes at once, part of the skeleton |

`@laravel/multiplex` (optional dependency from the skeleton, a terminal UI for running several commands
at once) is not installed on this machine. It is not needed to run the app.

Changes from the Laravel skeleton: React, React DOM, Mermaid and the Vite React plugin added.

---

## No API authentication package

`php artisan install:api` would also install **Laravel Sanctum** and a token table. Authentication is out
of scope for this task, so the API routes are registered without Sanctum.
