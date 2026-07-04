# SmartBackup API

Laravel 12 API for authenticated file backup, immutable versioning, asynchronous
AI content indexing, and semantic/hybrid file search.

Reference documents:

- [`BACKEND_DEVELOPMENT_ROADMAP.md`](BACKEND_DEVELOPMENT_ROADMAP.md) — the plan and API contract
- [`BACKEND_DEVELOPMENT_TODO.md`](BACKEND_DEVELOPMENT_TODO.md) — build progress
- [`docs/architecture/PHASE_0_DECISIONS.md`](docs/architecture/PHASE_0_DECISIONS.md) — decisions
- [`docs/api/openapi.yaml`](docs/api/openapi.yaml) — OpenAPI 3.1 spec (import into Postman/Insomnia/Bruno/Swagger)
- [`docs/api/collection.http`](docs/api/collection.http) — runnable request collection (VS Code REST Client / JetBrains)

## Requirements

- PHP 8.2+ and Composer 2
- MySQL 8
- A queue worker (AI indexing, purges, and account deletion run on the queue)
- A scheduler process (maintenance cleanup)

No Docker is required. Embeddings are stored as JSON and cosine similarity is
computed in the application layer, so no database vector extension is needed.

## Local setup

```bash
cp .env.example .env
composer install
php artisan key:generate
```

Create the database and set the `DB_*` values in `.env`:

```sql
CREATE DATABASE smartbackup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Migrate and (optionally) seed a demo account with sample, searchable files:

```bash
php artisan migrate
AI_PROVIDER=fake php artisan db:seed        # demo@smartbackup.test / Demo-Passw0rd
```

## Running

The API needs three processes in development:

```bash
php artisan serve                                  # HTTP API on http://localhost:8000
php artisan queue:work --queue=ai,default --tries=3  # indexing, purge, account deletion
php artisan schedule:work                          # maintenance cleanup (hourly/daily)
```

`composer dev` runs the server, a queue listener, and Vite together.

## AI provider

The default provider is **Google Gemini**. Provider details live in
`config/smartbackup.php` and are selected by `AI_PROVIDER`:

| `AI_PROVIDER` | Used by | Notes |
|---|---|---|
| `gemini` (default) | Deployment | Set `GEMINI_API_KEY`. Models: `gemini-2.5-flash`, `gemini-embedding-001`. |
| `openai` | Fallback | Set `OPENAI_API_KEY`. |
| `fake` | Tests / offline demo | Deterministic, no network, never billed. |

No controller or model calls a vendor SDK directly; every provider sits behind
the `EmbeddingProvider` / `DescriptionGenerator` contracts. Changing the
embedding model or dimensions requires a controlled reindex — keep
`AI_EMBEDDING_DIMENSIONS` equal to `AI_DATABASE_VECTOR_DIMENSIONS`. Never commit
API keys.

## API conventions

- Base URL `/api/v1`; JSON; `Authorization: Bearer <token>` (Sanctum).
- Public IDs are UUIDs; internal IDs and storage keys are never exposed.
- Pagination: `page[number]` / `page[size]` (max 100); filters: `filter[...]`.
- Uploads return `202 Accepted`; AI indexing continues asynchronously.
- Every response carries an `X-Request-Id` header.

Success envelope:

```json
{ "data": {}, "meta": { "request_id": "01J..." } }
```

Error envelope (stable `code` values such as `VALIDATION_FAILED`,
`INVALID_CREDENTIALS`, `CONFLICT`, `CHECKSUM_MISMATCH`, `RATE_LIMITED`,
`AI_UNAVAILABLE`):

```json
{ "message": "The given data was invalid.", "code": "VALIDATION_FAILED", "errors": {}, "request_id": "01J..." }
```

## Testing and formatting

The default suite uses in-memory SQLite for speed and forces `AI_PROVIDER=fake`,
so tests never call a real provider. CI verifies fresh migrations and the full
suite against a `mysql:8` service.

```bash
php artisan test          # full suite
vendor/bin/pint --test    # code style
php artisan migrate:fresh --force   # verify migrations (uses your DB connection)
```

## Maintenance commands

```bash
php artisan smartbackup:prune-idempotency-keys   # scheduled hourly
php artisan smartbackup:clean-orphaned-storage   # scheduled daily
```
