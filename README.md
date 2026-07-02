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
- MySQL 8
- A queue worker for later indexing phases

No Docker is required. Embeddings are stored as JSON and cosine similarity is
computed in the application layer, so no database vector extension is needed.

## Local setup

```text
cp .env.example .env
composer install
php artisan key:generate
```

Create the database and set the `DB_*` values in `.env`, for example:

```sql
CREATE DATABASE smartbackup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then run:

```text
php artisan migrate
php artisan serve
```

The API is served at `http://localhost:8000`.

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
checks. MySQL migrations are verified by CI.

```text
php artisan migrate:fresh --env=testing
php artisan test
vendor/bin/pint --test
```

The GitHub Actions workflow runs the complete suite against a `mysql:8` service.

## AI configuration

AI calls are not implemented in Phase 1, but all model and search decisions are
centralized in `config/smartbackup.php`.

Never commit `OPENAI_API_KEY`. CI and tests will use deterministic fake
providers when the indexing phase is implemented.
