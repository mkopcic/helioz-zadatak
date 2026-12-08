# 🔐 Security

What protects the API today, what is deliberately missing, and what a production version would add.

The task explicitly puts **authentication out of scope**, so the API is public: anyone who can reach it
can read and change every person. Everything below is written with that in mind: what is already in
place, and what changes once the app has users.

---

## ✅ In place

| Area | How | Where |
| ---- | --- | ----- |
| 🚦 Rate limiting | `throttle:api`, 60 requests per minute per client IP, `429` with `Retry-After` | `AppServiceProvider`, `bootstrap/app.php` |
| 🧾 Input validation | Form Request on create and update: types, lengths, birth year range, parent exists, not self, no cycle | `PersonRequest`, `NoParentCycle` |
| 🧱 Mass assignment | Two layers: the model accepts only its four fields (`#[Fillable]`), and the controller passes only `$request->validated()`; tested with `id` and `created_at` in the body | `Person`, `PersonController` |
| 💉 SQL injection | All queries go through Eloquent / the query builder with bound parameters. The one SQL string (the recursive cycle check, which the query builder cannot express) is a constant with `?` placeholders | everywhere, `NoParentCycle` |
| 🧬 Data integrity | Foreign key with `ON DELETE SET NULL`, enforced by the database, not only by the app | people migration |
| 🧼 XSS | React escapes all text; the Mermaid diagram escapes `` " # < > & ` `` in names and runs with `securityLevel: 'strict'` (Mermaid sanitises its SVG output) | `family.js`, `MermaidDiagram.jsx` |
| 📤 Output shape | API Resource with an explicit field list, so a new column is never exposed by accident | `PersonResource` |
| ⚠️ Errors | API errors are always JSON (`404`, `422`, `429`); stack traces only when `APP_DEBUG=true` | `bootstrap/app.php` |
| 📝 Audit trail | Every create, update, move and delete is stored in `activity_log` with old and new values and the source (API with IP, or console) | `Person`, `ActivityLogService` |
| 📜 Request log | One line per API request with status and duration; `4xx` as warning, `5xx` as error | `LogApiRequests` |
| 📦 Dependencies | `composer audit` and `npm audit`: no known vulnerabilities (checked on 2026-12-08) | `composer.lock`, `package-lock.json` |

---

## 🚦 Rate limiting

```php
// AppServiceProvider::boot()
RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));

// bootstrap/app.php
$middleware->throttleApi();   // adds throttle:api to the api middleware group
```

- **Why 60 per minute per IP:** there are no users to count by, so the IP is the only key. The React app
  needs two requests per change (the change and a list reload), so a person editing by hand never gets
  near the limit, while a script flooding the API is stopped.
- Every response carries `X-RateLimit-Limit` and `X-RateLimit-Remaining`; a rejected request gets `429`
  with `Retry-After`. The React app shows "Too many requests. Wait a minute and try again."
- `LogApiRequests` runs before the throttle, so rejected requests are still logged (`WARNING ... 429`).
- Tested in `tests/Feature/ApiRateLimitTest.php` (limit headers, the 61st request, per-IP counting, reset
  after a minute).

**What production would change:**

- 🧭 **Trusted proxies.** Behind a load balancer or Cloudflare, `$request->ip()` is the proxy's address
  and every client would share one bucket. Configure `$middleware->trustProxies(at: [...])` so the real
  client IP is used.
- 👤 **Per user, not per IP,** once there is authentication: `->by($request->user()?->id ?: $request->ip())`.
- ✍️ **A stricter limit for writes** (for example 20 per minute for `POST`/`PUT`/`DELETE`) if abuse shows up;
  one limit is enough for now.
- 🗄️ **Shared counter across servers:** the limiter uses the cache, so with several app servers the cache
  must be shared (Redis, and `throttleWithRedis()`).

---

## 🔓 Authentication and authorization (not implemented, out of scope)

`php artisan install:api` was deliberately **not** run: it installs Laravel Sanctum and a
`personal_access_tokens` table, which would be unused code without login. With users, this is the plan:

| Step | What | Why |
| ---- | ---- | --- |
| 1 | **Sanctum** (`install:api`). Same-origin React app → cookie-based SPA authentication (`statefulApi()`); tokens only for third-party or mobile clients | No tokens in `localStorage`, where any XSS could read them |
| 2 | **Ownership:** `user_id` (or `family_id`) on `people` | People belong to someone |
| 3 | **Scope every query** to the current user: `$request->user()->people()` or a global scope | One user must never see another user's family |
| 4 | **Policy** (`PersonPolicy`) for view / update / delete, and the parent must belong to the same user (`Rule::exists(...)->where('user_id', ...)`) | Without it, a user could attach their person to someone else's tree by guessing an id |
| 5 | **404 instead of 403** for other users' people (resolving `{person}` through the owner, or through a global scope, gives this naturally) | Does not reveal which ids exist |
| 6 | **Tests:** "user A cannot read, change, delete or use as a parent a person of user B" | Isolation is the most expensive bug to ship |

Related consequences:

- 🍪 **CSRF:** today the API is stateless (no session, no cookies), so CSRF does not apply. With Sanctum's
  cookie authentication it does: the SPA first calls `/sanctum/csrf-cookie`, and Laravel checks the
  `X-XSRF-TOKEN` header.
- 🌍 **CORS:** the framework default allows any origin on `api/*`. Without authentication that changes
  nothing (anyone can use `curl` anyway). With authentication, publish `config/cors.php` and allow only the
  app's own origin.
- 🔢 **Sequential ids** (`/api/people/9`) are guessable. That is fine once every lookup is scoped to the
  owner (step 3); UUIDs or ULIDs would only hide the count, not replace authorization.

---

## 🗑️ Safe deletion

- **Hard delete, as the task describes it:** the person is removed and the database sets the children's
  `parent_id` to `null` (`ON DELETE SET NULL`). Children are never deleted with their parent (no cascade).
- **Confirmation is a UI concern.** The React app asks before deleting and says how many children will be
  left without a parent; the API itself follows REST and deletes on `DELETE`. With authentication, the
  policy decides who may delete.
- **Recovery:** the activity log keeps the deleted person's fields (`attribute_changes.old`) and the ids of
  the children that lost their parent (`properties.children_kept_without_parent`). That is enough to
  restore by hand; there is no "undo" endpoint.
- **Why not soft deletes:** with `SoftDeletes` the row stays, so the foreign key never fires and the
  children would keep pointing at a "deleted" parent. The app would then have to clear `parent_id` itself
  (in a transaction), and restoring would raise a new question: should the children be reattached? For
  this task the database rule is simpler and cannot be bypassed. In a real product, where an accidental
  delete of a family branch matters, soft deletes plus a restore that reattaches the children would be
  worth that extra code.

---

## 🔁 Idempotency and duplicate requests

| Method | Idempotent | Behaviour here |
| ------ | ---------- | -------------- |
| `GET` | ✅ | Reads only |
| `PUT` / `PATCH` | ✅ | Sends the whole person; repeating it gives the same state (the second time the activity log records nothing, because nothing changed) |
| `DELETE` | ✅ (state) | The second call returns `404`, but the data ends up the same |
| `POST` | ❌ | Each call creates a new person |

- The React form disables **Save** while a request is running, so a double click does not create two people.
- A client that **retries** a `POST` after a timeout could still create a duplicate. Names are not unique on
  purpose (two people may share a name and birth year), so a unique index is not the answer. The standard
  fix is an **`Idempotency-Key` header**: the server stores the key with the first response (cache, about
  24 hours) and returns the same response for a repeated key. Not implemented: no client here retries
  automatically.

---

## 🧩 Model scopes and data isolation

- **No global scope today:** there is one shared dataset and no tenants or users.
- **With users or tenants:** a global scope (or always querying through a relation) on `Person`, an index
  that starts with the owner column (`user_id, last_name, first_name`), and tests that prove the isolation.
  Global scopes are easy to bypass by mistake (`withoutGlobalScopes()`, raw queries, a validation
  `exists` rule that ignores the scope), so the tests matter more than the scope itself.
- **No local scopes:** the only query is "all people, sorted"; a scope such as `roots()` would have no
  caller, because the tree is built on the client.

---

## 🧱 Input, output and resource limits

- Names: required strings of at most 100 characters, trimmed (a name of only spaces counts as missing);
  birth year: integer from 1 to the current year; `parent_id`: integer that must exist. Unknown fields are
  ignored (only validated fields are saved).
- **No pagination** (out of scope): `GET /api/people` returns every row. With large data this becomes both
  a performance and a denial-of-service problem; the fix is cursor pagination plus a separate tree endpoint
  (or a recursive CTE) instead of loading everything on the client.
- **Concurrent edits** can create a cycle that each request alone would not (both pass validation).
  The fix is a transaction with `lockForUpdate()` on the ancestor chain during a parent change; see the
  README, "Assumptions and trade-offs".

---

## 📜 Logs and personal data

Genealogy data is personal data (names, birth years, family links), and the logs add IP addresses.

- `activity_log` and `laravel.log` both contain names; the activity log also stores the client IP.
- **Retention:** `activitylog:clean` removes activity entries older than 365 days (`config/activitylog.php`)
  and is scheduled daily in `routes/console.php` (tested). Production needs the scheduler running (a cron
  entry for `php artisan schedule:run`). `laravel.log` is not rotated yet: the `daily` log channel with a
  limited number of days would do it.
- Under GDPR, a request to delete a person would also have to cover their activity log entries and logs,
  not only the `people` row.

---

## 🛠️ Development tools and production configuration

| Item | Local (now) | Production |
| ---- | ----------- | ---------- |
| `APP_DEBUG` | `true` (stack traces, Debugbar) | **must be `false`** |
| Debugbar, Log Viewer, Scramble | dev dependencies | not installed (`composer install --no-dev`) |
| Debugbar | on when `APP_DEBUG=true` | off with `APP_DEBUG=false` even if installed |
| Scramble `/docs/api` | open | only in the `local` environment (`RestrictedDocsAccess`) |
| Log Viewer `/log-viewer` | open | returns `403` until a `viewLogViewer` gate is defined (`require_auth_in_production`) |
| HTTPS, security headers (HSTS, CSP, `X-Content-Type-Options`) | not configured | web server or middleware; part of deployment, which is out of scope |
| Secrets | `.env` (not committed); `.env.example` has no secrets | environment variables or a secret store |

---

## 📋 Priorities if this became a real product

1. 🔓 Authentication (Sanctum SPA cookies), ownership column, scoped queries, policy, isolation tests.
2. 🔀 Transaction with row locks for parent changes (cycle safety under concurrency).
3. 🧭 Trusted proxies and a per-user rate limit.
4. 📄 Pagination and a server-side tree for large families.
5. 🗑️ Soft deletes with a restore that reattaches children, if accidental deletes become a real risk.
6. 📜 Rotation of `laravel.log` and a GDPR erasure procedure (activity log retention is already scheduled).
