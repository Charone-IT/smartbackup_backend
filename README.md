# SmartBackup API

Laravel 12 API for authenticated file backup, immutable versions, asynchronous
AI content indexing, and semantic file search.

The implementation follows:

- [`BACKEND_DEVELOPMENT_ROADMAP.md`](BACKEND_DEVELOPMENT_ROADMAP.md)
- [`BACKEND_DEVELOPMENT_TODO.md`](BACKEND_DEVELOPMENT_TODO.md)
- [`docs/architecture/PHASE_0_DECISIONS.md`](docs/architecture/PHASE_0_DECISIONS.md)

## Requirements

- PHP 8.2 or newer
- Composer 2
- PostgreSQL with pgvector
- A queue worker for later indexing phases

Docker Compose can provide the API, PostgreSQL/pgvector, and Mailpit.

## Local setup

```text
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

When using a local PostgreSQL installation, update the `DB_*` values in `.env`.
The configured database user needs permission to run:

```sql
CREATE EXTENSION IF NOT EXISTS vector;
```

## Docker setup

```text
cp .env.example .env
php artisan key:generate
docker compose up -d postgres mailpit
docker compose run --rm api php artisan migrate
docker compose up -d api
```

Services:

- API: `http://localhost:8000`
- Mailpit UI: `http://localhost:8025`
- PostgreSQL: `localhost:5432`

## API foundation

```text
GET /api/v1/health
GET /api/v1/capabilities
GET /api/v1/auth-check        Authorization: Bearer <token>
```

Successful JSON responses use:

```json
{
  "data": {},
  "meta": {
    "request_id": "01J..."
  }
}
```

Errors use:

```json
{
  "message": "Authentication is required.",
  "code": "AUTHENTICATION_REQUIRED",
  "errors": {},
  "request_id": "01J..."
}
```

Every HTTP response includes the same request identifier in the
`X-Request-Id` header.

## Testing and formatting

The default local test suite uses in-memory SQLite for fast HTTP and unit
checks. PostgreSQL/pgvector migrations are verified by CI.

```text
php artisan migrate:fresh --env=testing
php artisan test
vendor/bin/pint --test
```

The GitHub Actions workflow runs the complete suite against
`pgvector/pgvector:pg17`.

## AI configuration

AI calls are not implemented in Phase 1, but all model and search decisions are
centralized in `config/smartbackup.php`.

Never commit `OPENAI_API_KEY`. CI and tests will use deterministic fake
providers when the indexing phase is implemented.
