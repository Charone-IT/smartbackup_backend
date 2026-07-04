# Phase 0 Architecture Decisions

**Status:** Accepted for the SmartBackup prototype  
**Date:** 2026-07-01  
**Implementation branch:** `feature/prototype-backup-api`

## Database and vector search

- Primary database: MySQL 8.
- Local setup is basic (PHP, Composer, MySQL, `php artisan serve`); **no Docker**.
- Vector storage: embeddings are stored as JSON (MySQL has no native vector
  type in this prototype).
- Vector distance: cosine similarity, computed in the application layer over an
  owner-scoped candidate set (latest-version, non-trashed).
- No database vector extension or vector index is required for the prototype. A
  native vector store is a documented later option if the dataset outgrows
  in-memory ranking.
- SQLite in-memory remains available for fast framework-level local tests. MySQL
  is the authoritative migration and integration-test database.

CI runs fresh migrations and the full test suite against a `mysql:8` service in
GitHub Actions (`.github/workflows/backend.yml`).

**History:** The initial foundation targeted PostgreSQL 17 + pgvector with a
Docker Compose stack. On 2026-07-01 the project was switched to MySQL with a
basic, Docker-free setup; the Postgres/pgvector and Docker artifacts were
removed accordingly.

## AI provider and models

- Provider: **Google Gemini** behind application-owned interfaces (`AI_PROVIDER=gemini`).
  OpenAI implementations remain available behind the same contracts as a fallback.
- Description model: `gemini-2.5-flash`.
- Embedding model: `gemini-embedding-001` (output dimensionality 1,536).
- Embedding dimensions: 1,536.
- Provider details are configuration, not domain logic. Tests and CI must use
  deterministic fakes (`AI_PROVIDER=fake`) and must never call a billable provider.

The description task is bounded structured summarization, so a fast Flash-class
model is preferred over a frontier model for prototype latency and cost. Gemini
supports structured JSON output (`responseSchema`) for the description/keywords,
and a configurable embedding `outputDimensionality`, which is pinned to 1,536 to
match the stored vector size.

References:

- <https://ai.google.dev/gemini-api/docs/embeddings>
- <https://ai.google.dev/gemini-api/docs/structured-output>

## File limits

- Maximum file size for AI processing: 10 MiB (`10,485,760` bytes).
- Maximum normal prototype backup upload: 500 MiB (`524,288,000` bytes).
- Files above the AI limit may still be backed up, but are marked
  `skipped_size`.

## Initial AI-readable MIME types

- `text/plain`
- `text/markdown`
- `application/pdf` (text-bearing PDFs only)
- `application/vnd.openxmlformats-officedocument.wordprocessingml.document`
- `text/csv`
- `application/csv`
- `application/json`

Images, audio, video, archives, executables, scanned PDFs requiring OCR, and
password-protected documents are not AI-indexed in the first prototype.

## Privacy and encryption

AI indexing is opt-in. The consent shown to a user must communicate:

> I allow SmartBackup to securely process the readable contents of eligible
> backed-up files using the configured AI service so descriptions and search
> indexes can be created. I understand these files use encrypted transport and
> server-managed encryption at rest, not device-only end-to-end encryption. I
> can disable indexing and delete generated indexes later.

Rules:

- No content leaves the server without recorded user consent.
- Backup content is private and is never exposed through a public storage link.
- Extracted full text is transient and is not retained by default.
- Logs must not contain file content, provider payloads, API tokens, signed
  download URLs, or physical storage keys.
- Revoking consent stops new indexing. Existing indexes are removed through the
  authenticated index-deletion workflow implemented in Phase 5.
- True end-to-end encryption is deferred because server-side AI cannot read
  device-only encrypted content.

## Sample evaluation corpus

The non-sensitive corpus is under `tests/Fixtures/ai-evaluation/`.

- Six synthetic documents cover finance, disaster recovery, HR, product launch,
  travel, and customer support.
- `queries.json` contains twelve natural-language queries and expected document
  matches.
- Phase 6 will add fixed fake vectors and ranking thresholds. Live provider
  output is never used as a deterministic CI assertion.

## Configuration invariants

- `AI_EMBEDDING_DIMENSIONS` must be positive.
- `AI_EMBEDDING_DIMENSIONS` must equal
  `AI_DATABASE_VECTOR_DIMENSIONS`.
- Semantic and lexical search weights must total exactly 1.0 within floating
  point tolerance.
- A model/dimension change requires a controlled reindex; it must not happen as
  an unnoticed environment-only deployment change.
