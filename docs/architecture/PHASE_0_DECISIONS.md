# Phase 0 Architecture Decisions

**Status:** Accepted for the SmartBackup prototype  
**Date:** 2026-07-01  
**Implementation branch:** `feature/prototype-backup-api`

## Database and vector search

- Primary database: PostgreSQL 17.
- Vector extension: pgvector.
- Local/development image: `pgvector/pgvector:pg17`.
- Vector distance: cosine distance.
- Vector index: HNSW with `vector_cosine_ops` when the Phase 5 content tables
  are created.
- SQLite remains available only for fast framework-level local tests. PostgreSQL
  is the authoritative migration and integration-test database.

The repository provides both `compose.yaml` and a PostgreSQL/pgvector GitHub
Actions service. GitHub Actions run
[`28495640326`](https://github.com/Charone-IT/smartbackup_backend/actions/runs/28495640326)
successfully ran fresh migrations and the full test suite against
`pgvector/pgvector:pg17`. This workstation does not currently have Docker or a
native PostgreSQL service, so local PostgreSQL execution requires installing a
Docker-compatible runtime or pointing `.env` to an existing PostgreSQL server.

## AI provider and models

- Provider: OpenAI behind application-owned interfaces.
- Description model: `gpt-5.4-mini`.
- Embedding model: `text-embedding-3-small`.
- Embedding dimensions: 1,536.
- Provider details are configuration, not domain logic. Tests and CI must use
  deterministic fakes and must never call a billable provider.

The description task is bounded structured summarization, so the mini model is
preferred over a frontier model for prototype latency and cost. OpenAI documents
embeddings as suitable for relevance-ranked search and documents 1,536 as the
default size of `text-embedding-3-small`.

References:

- <https://developers.openai.com/api/docs/models/gpt-5-mini>
- <https://developers.openai.com/api/docs/guides/embeddings>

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
