# SmartBackup Backend — Complete Development TODO

**Derived from:** `BACKEND_DEVELOPMENT_ROADMAP.md` and `DATABASE_CLASS_DIAGRAM_SPEC.txt`
**Created:** 2026-07-01
**Repo state at start:** Fresh Laravel 12 skeleton (single `initial commit`). Only the
default `User` model exists. Sanctum is **not** installed, there is **no** `/api/v1`,
and no domain migrations/models/controllers exist yet.

## How to use this file

- Work top to bottom; phases are ordered by dependency.
- Check a box only when its code **and** its tests pass (`php artisan test` + `pint`).
- Each phase ends with the roadmap's exit criteria — do not advance until they hold.
- Legend: `[ ]` not started · `[~]` in progress · `[x]` done.

---

## ⚠️ Phase 0 — Decisions & infrastructure (0.5–1 day)

### Blocking discrepancies to resolve first
- [x] **Switch database from MySQL to PostgreSQL.** `.env` currently has
  `DB_CONNECTION=mysql` (port 3306). The roadmap and vector search **require
  PostgreSQL + pgvector**. Update `.env` / `.env.example`:
  `DB_CONNECTION=pgsql`, `DB_PORT=5432`, valid Postgres credentials.
- [x] Confirm a PostgreSQL instance with the `pgvector` extension is available
  locally and in deployment (managed PG or a docker image such as `pgvector/pgvector`).
  `pgvector/pgvector:pg17` is configured in Compose and CI. The current
  workstation has neither Docker nor native PostgreSQL; GitHub Actions run
  `28495640326` verified the fresh PostgreSQL migration, vector extension, and
  complete test suite against the same image.
- [x] Fix `APP_NAME` / `APP_URL` (currently `Laravel` / a placeholder domain) if desired.

### Product/config decisions to lock in
- [x] Choose AI provider + models (description model, embedding model, embedding
  **dimensions**). Record them in config, not just `.env`.
- [x] Confirm `AI_MAX_FILE_BYTES` = 10 MB and the normal upload cap (default policy 500 MB).
- [x] Confirm the initial supported MIME set (text, markdown, PDF-with-text, DOCX, CSV, JSON).
- [x] Confirm consent wording and the "server-readable, not E2E" encryption decision.
- [x] Create implementation branch: `feature/prototype-backup-api`.
- [x] Assemble a non-sensitive sample corpus + 10–20 expected search queries for evaluation.

**Exit:** decisions recorded; Postgres+pgvector reachable; sample corpus exists.

**Phase 0 status:** Complete on 2026-07-01. PostgreSQL/pgvector was verified in
CI; developers need Docker or an existing PostgreSQL server to run it locally.

---

## Phase 1 — API foundation (1–2 days)

- [x] Run `php artisan install:api` (installs Sanctum + `routes/api.php`).
- [x] Publish/verify the `personal_access_tokens` migration.
- [x] Create `routes/api.php` with a `/api/v1` route group and register it in `bootstrap/app.php`.
- [x] Configure the `pgsql` connection; add a migration that runs `CREATE EXTENSION IF NOT EXISTS vector;`.
- [x] Add `config/smartbackup.php` (or `config/ai.php`) for all AI/search knobs
      (`AI_ENABLED`, provider, models, dimensions, limits, weights, thresholds, timeouts, attempts).
- [x] Boot-time guard: assert configured embedding dimension matches the DB vector column.
- [x] Shared response layer:
  - [x] Success envelope `{ data, meta: { request_id } }`.
  - [x] Error envelope `{ message, code, errors, request_id }` with the roadmap's error codes.
  - [x] `request_id` middleware (ULID) attached to every response + logs.
  - [x] Central exception handler mapping to the error codes (no stack traces in prod).
- [x] Create module directories per roadmap §6.1: `Contracts/`, `DTOs/`, `Enums/`,
      `Http/Controllers/Api/V1`, `Http/Requests/Api/V1`, `Http/Resources/Api/V1`,
      `Jobs/`, `Policies/`, `Services/{Ai,Backup,Files,Search}`.
- [x] `GET /api/v1/health` (**public**) — liveness + version, no secrets.
- [x] `GET /api/v1/capabilities` — supported MIME types, upload limits, AI limit, feature flags.
- [x] Add Pint config + a CI workflow running Pint and PHPUnit.
- [x] Optional: Docker Compose (app + Postgres/pgvector + Mailpit).

**Exit:** health/capabilities tested; migrations run from empty DB; `auth:sanctum` protects a sample route.

**Phase 1 status:** Complete on 2026-07-01. Local result: 13 passed tests,
1 PostgreSQL-only test skipped, 85 assertions. CI result: Pint and the full
PostgreSQL/pgvector migration/test jobs passed in run `28495640326`.

---

## Phase 2 — Authentication & account (1–2 days)

### Migrations / models
- [ ] Extend `users`: `public_id` (UUID, unique), `ai_indexing_consent` (bool, default false),
      `ai_consent_at` (nullable). Add `UNIQUE lower(email)`.
- [ ] `User` model: `getRouteKeyName()=public_id`, consent helpers
      (`grantAiConsent`, `revokeAiConsent`, `hasAiConsent`), `revokeAllTokens()`, relations.

### Endpoints (§11.2) — all public ones rate-limited separately
- [ ] `POST /auth/register` (public, `201`) — creates account, issues device token, records consent.
- [ ] `POST /auth/login` (public, `200`) — validates credentials, issues device token.
- [ ] `POST /auth/forgot-password` (public, `202`) — no account-existence disclosure.
- [ ] `POST /auth/reset-password` (public, `200`).
- [ ] `POST /auth/email/verification-notification` (`202`).
- [ ] `POST /auth/logout` (`204`) — revoke current token.
- [ ] `POST /auth/logout-all` (`204`) — revoke all tokens.
- [ ] `GET /me` (`200`) / `PATCH /me` (`200`) — profile + allowed preferences.
- [ ] `PATCH /me/password` (`204`) — requires current password.
- [ ] `DELETE /me` (`202`) — queue account + file deletion.
- [ ] `GET /me/devices` (`200`) — list tokens, never token values.
- [ ] `DELETE /me/devices/{tokenId}` (`204`) — revoke one device token.
- [ ] Form requests + API resources for all of the above.
- [ ] Rate limiters for register / login / forgot-password / reset-password.

**Exit:** every §11.2 endpoint tested; a token cannot read another user's account or devices.

---

## Phase 3 — Backup domain: policy & sessions (1–2 days)

### Enums
- [ ] `BackupFrequency`, `BackupNetwork`, `StorageDestination`, `BackupSessionStatus`,
      `FileCategory`, `AiIndexingStatus` (backed enums matching the spec).

### `backup_policies` (one per user)
- [ ] Migration with all columns + checks (`battery 0–100`, `maximum_file_bytes > 0`,
      JSON array defaults, `UNIQUE(user_id)`).
- [ ] Model methods: `replaceSettings`, `includesCategory`, `excludesPath`,
      `permitsFile`, `shouldRequestAiIndexing`.
- [ ] `GET /backup-policy` (`200`) / `PUT /backup-policy` (`200`, create-or-replace).

### `backup_sessions`
- [ ] Migration: counters, status, timestamps, `UNIQUE(user_id, client_session_id)`, `CHECK counters >= 0`.
- [ ] Model state machine: `canTransitionTo`/`transitionTo`, `startProcessing`,
      `recordSuccessfulUpload`, `recordFailedUpload`, `complete`, `markPartial`,
      `fail`, `cancel`, `reopenForRetry`, `completionPercentage`, `scopeForUser`.
- [ ] `POST /backup-sessions` (`201`, idempotent via `client_session_id`).
- [ ] `GET /backup-sessions` (`200`, paginated + status filter).
- [ ] `GET /backup-sessions/{session}` (`200`).
- [ ] `POST /backup-sessions/{session}/complete` (`202`).
- [ ] `POST /backup-sessions/{session}/cancel` (`200`).
- [ ] `POST /backup-sessions/{session}/retry` (`202`).
- [ ] UUID/ULID route-model binding on `public_id`.
- [ ] Policies for backup policy + sessions.

**Exit:** sessions open/complete/cancel/list/retry; invalid transitions return `409`; idempotent create tested.

---

## Phase 4 — Private file CRUD & versioning (2–3 days)

### Migrations / models
- [ ] `files` — spec §8.5: `public_id`, `client_file_id`, `name`, `relative_path`,
      `extension`, `mime_type`, `category`, `latest_version_id`, `version_count`,
      `deleted_at`; `UNIQUE(user_id, client_file_id)`. Scopes/mutators per class diagram.
- [ ] `file_versions` — spec §8.6: immutable copies; `client_upload_id`, `disk`,
      `storage_key`, `sha256`, `ai_status`, failure fields, `indexed_at`;
      `UNIQUE(file_id, version_number)`, `UNIQUE(file_id, client_upload_id)`, `UNIQUE(storage_key)`.
- [ ] Separate migration for the **circular** `files.latest_version_id` FK (after both tables exist).
- [ ] Model AI-status helpers on `FileVersion` (`queueForIndexing`, `markAiSkipped`,
      `markAiFailed`, `markIndexed`, `transitionAiTo`, `hasSameContentAs`, scopes).
- [ ] `idempotency_keys` table + model (§ notifications/idempotency) for uploads/restore/register/session.
- [ ] Factories for `files` and `file_versions`.

### Services
- [ ] `FileStorageService` — validate generated keys, store/stream private files.
- [ ] `FileVersionService` — create logical files + immutable versions.
- [ ] Path normalization util — reject `../` traversal; `relative_path` is display-only.
- [ ] Server-side storage key: `backups/{user_public_id}/{file_public_id}/v{n}/{random}`.

### Upload (§11.5, §12.1)
- [ ] `POST /backup-sessions/{session}/files` (multipart, `202`).
  - [ ] Validate metadata + **server-detected** MIME (never trust client MIME/extension).
  - [ ] Stream to temp private path while computing SHA-256 + size; reject checksum mismatch.
  - [ ] DB transaction: upsert logical file, create immutable version, bump session counters.
  - [ ] Move temp object to final key; on DB failure delete orphan; on move failure roll back.
  - [ ] Determine AI eligibility; dispatch `IndexFileVersion` **after commit** when eligible.
  - [ ] Idempotency by `client_upload_id` / `Idempotency-Key` returns original result.

### File metadata & trash (§11.6)
- [ ] `GET /files` (`200`) — pagination + filters (`status`, `category`, `trash`,
      `ai_status`, `modified_after`, `path_prefix`, lexical `query`) + sort.
- [ ] `GET /files/{file}` (`200`).
- [ ] `PATCH /files/{file}` (`200`) — rename / normalize path.
- [ ] `DELETE /files/{file}` (`204`) — soft delete to trash.
- [ ] `POST /files/{file}/restore` (`200`).
- [ ] `DELETE /files/{file}/purge` (`202`) — async remove metadata, indexes, stored versions.
- [ ] `GET /files/{file}/download` (`200`/`302`) — authorized stream / temp URL; never expose `storage_key`.

### File versions (§11.7)
- [ ] `GET /files/{file}/versions` (`200`).
- [ ] `GET /files/{file}/versions/{version}` (`200`).
- [ ] `GET /files/{file}/versions/{version}/download` (`200`/`302`).
- [ ] `POST /files/{file}/versions/{version}/restore` (`201`) — **copy old → new latest version** (audit trail preserved).
- [ ] `DELETE /files/{file}/versions/{version}` (`202`) — cannot delete the current version.
- [ ] `DeleteStoredFile` job for retryable physical deletion.
- [ ] `File`/`FileVersion` policies; ownership enforced **in queries**, not post-load.
- [ ] Storage fakes + end-to-end feature tests.

**Exit:** ownership isolation proven; duplicate idempotent uploads don't duplicate versions;
version restore creates a new latest version; no response leaks physical paths.

---

## Phase 5 — Text extraction & AI indexing (2–4 days)

### Contracts / DTOs
- [ ] `Contracts/Files/TextExtractor`, `Contracts/Ai/DescriptionGenerator`, `Contracts/Ai/EmbeddingProvider`.
- [ ] DTOs: `ExtractedDocument`, `FileDescription`, `EmbeddingVector`.

### Extraction & eligibility
- [ ] Extractors: plain text, markdown, PDF (text), DOCX, CSV, JSON.
- [ ] `FileTextExtractionService` routes MIME → extractor.
- [ ] `FileEligibilityService` (§7.2): consent + requested + supported MIME + size ≤ limit +
      not archive/exe + non-empty text + checksum not already indexed for user/model.
- [ ] Content normalization: encoding, strip control chars, enforce `AI_MAX_EXTRACTED_CHARACTERS`.

### Vector storage
- [ ] `file_content_indexes` migration (§8.7) — `VECTOR(D)`, `UNIQUE(file_version_id)`, `content_hash` idx.
- [ ] `file_content_chunks` migration (§8.8) — `VECTOR(D)`, `UNIQUE(index_id, sequence)`.
- [ ] Add HNSW `vector_cosine_ops` indexes once dimension/dataset size are fixed.
- [ ] Models + `scopeNearestTo`, `cosineSimilarityTo`, `replaceMetadata`, `replaceChunks`.

### Providers
- [ ] HTTP-client-backed provider implementations behind the interfaces (no vendor SDK in controllers/models).
- [ ] **Fake** description + embedding providers for tests/CI (never bill a real service).
- [ ] Bind provider implementations in a service provider based on config.

### Indexing job (§12.2)
- [ ] `IndexFileVersion` job (queue `ai`), idempotent, with overlap prevention / lock.
  - [ ] Early return if index exists for same content hash + model.
  - [ ] Re-check ownership, consent, existence, MIME, size.
  - [ ] Status flow: `extracting → describing → embedding → indexed` (+ timestamp).
  - [ ] Structured description output (`description`, `keywords`, `language`) with validation.
  - [ ] Bounded chunking; batch embeddings; upsert index + chunks in one transaction.
  - [ ] Emit file-indexed notification.
  - [ ] Failure: stable code + sanitized message, mark `failed`, exponential backoff for
        transient errors, no endless retry for unsupported/empty, no partial vectors in search.
- [ ] `FileIndexingService` owning all state transitions + retries.

### Endpoints (§11.8)
- [ ] `GET /files/{file}/index-status` (`200`).
- [ ] `POST /files/{file}/reindex` (`202`) — re-checks consent/eligibility; server picks model.
- [ ] `DELETE /files/{file}/index` (`202`) — remove description/chunks/vectors, keep backup.

**Exit:** every supported fixture indexes via fake provider; unsupported/oversized/empty/
non-consented get correct skip status; retries don't duplicate chunks/indexes.

---

## Phase 6 — Semantic / hybrid search (2–3 days)

- [ ] `FileSearchService`: normalize/validate query + filters.
- [ ] Embed one query; **owner-scoped** pgvector retrieval (`user_id` inside the query).
- [ ] Lexical scoring over filename / description / keywords, normalized to [0,1].
- [ ] Score blend (config weights): `semantic*0.85 + lexical*0.15`; `match_percentage = round(score*100,1)`.
- [ ] Merge chunk hits → one result per logical file; search **latest version only**; exclude trash.
- [ ] Apply `minimum_match_percentage` / `AI_SEARCH_MIN_SCORE`; omit low-quality matches.
- [ ] Brief query-embedding cache keyed by normalized query + embedding model.
- [ ] Per-user search rate limit.
- [ ] Response with `match_percentage`, `match_type`, description, safe snippet,
      matched keywords, `download_url`, and the score-is-relevance notice.
- [ ] `search_queries` table + model; record `result_count`, `duration_ms`, `top_score`.
- [ ] Endpoints (§11.9):
  - [ ] `POST /ai/search` (`200`).
  - [ ] `GET /ai/search-history` (`200`).
  - [ ] `DELETE /ai/search-history` (`204`).
  - [ ] `DELETE /ai/search-history/{search}` (`204`).
- [ ] Generic safe error when provider unavailable.
- [ ] Evaluate against sample corpus; tune weights/threshold.

**Exit:** expected files rank above unrelated ones; deleted/other-user files never appear;
results include percentage, description, safe snippet, download endpoint.

---

## Phase 7 — Dashboard, storage, recommendations, notifications (1–2 days)

- [ ] `notifications` table (Laravel DB notifications) + notification classes for:
      backup completed/failed, file indexed, indexing failed, restore completed.
- [ ] `GET /dashboard` (`200`) — protected/pending/failed counts, recent activity, health score (from real records).
- [ ] `GET /storage` (`200`) — bytes + file counts by category and destination.
- [ ] `GET /recommendations` (`200`) — **deterministic rules only** (unindexed docs,
      failed uploads, duplicates by checksum, not-backed-up); no generative tokens.
- [ ] Notification endpoints (§11.11):
  - [ ] `GET /notifications` (`200`, filter unread).
  - [ ] `PATCH /notifications/{notification}` (`200`).
  - [ ] `POST /notifications/mark-all-read` (`204`).
  - [ ] `DELETE /notifications/{notification}` (`204`).

**Exit:** all aggregate values derive from real records, not hard-coded UI values.

---

## Phase 8 — Hardening & API handoff (2–3 days)

- [ ] Full authorization + validation audit (policies on every user-owned model).
- [ ] Rate-limit tests (login/upload/reindex/search) + provider-outage tests.
- [ ] Account-deletion job: delete tokens, vectors, metadata, all stored versions.
- [ ] Orphan-storage cleanup job + scheduled expired-idempotency-key cleanup.
- [ ] Structured logs with sensitive-field redaction; verify no content/tokens/keys/paths logged.
- [ ] CORS restricted to known clients.
- [ ] `php artisan pint` clean + full `php artisan test` green.
- [ ] OpenAPI 3.1 spec matching implemented routes/schemas, with examples + error responses.
- [ ] Export an importable API collection + local environment.
- [ ] Seed a demo account + sample files (no real personal data).
- [ ] README: setup, migrations, queue workers (`--queue=ai,default`), scheduler, AI config, test commands.

**Exit:** fresh dev can run API + worker + DB + tests from README; full acceptance scenario (§18) passes; contract frozen for Flutter.

---

## Cross-cutting checklist (verify continuously)

### Security (roadmap §14)
- [ ] Sanctum tokens stored hashed; plain token returned once.
- [ ] Ownership conditions in queries, not post-load checks.
- [ ] Server MIME detection; random storage names; strict path normalization.
- [ ] Private disk only — **no `storage:link`** for backup content.
- [ ] Secrets only in env/secret storage; prod errors hide traces/paths.
- [ ] Require `ai_indexing_consent` before any content leaves for the provider.
- [ ] Never log extracted content, signed URLs, tokens, or provider payloads.

### Testing (roadmap §16) — build tests alongside each phase
- [ ] Unit: eligibility, path traversal, state transitions, MIME/category mapping,
      score/percentage clamping, AI-response validation, chunking, checksum/dedup.
- [ ] Feature: every endpoint's success/validation/auth/authorization; A-cannot-touch-B;
      upload limits/MIME/checksum/idempotency; trash exclusion+restore; version restore;
      consent disabled/revoked; search filters/thresholds; rate limits.
- [ ] Integration: pgvector similarity vs fixtures; storage adapter; queued job chain with
      fake providers; password-reset mail via fakes.
- [ ] AI evaluation set: fixed fake vectors; test ordering + threshold, not live float scores.

### API conventions (roadmap §10)
- [ ] `/api/v1`, JSON, Bearer auth, UUID/ULID public IDs, UTC ISO-8601.
- [ ] Pagination `page[number]`/`page[size]` (max 100); `sort=`; `filter[...]=`.
- [ ] `Idempotency-Key` on register, session create, upload, restore.
- [ ] `202 Accepted` for uploads while indexing continues.

---

## End-to-end acceptance scenario (roadmap §18 — final gate)

- [ ] 1. Register User A + User B.
- [ ] 2. A creates policy + session.
- [ ] 3. A uploads a small PDF with valid checksum.
- [ ] 4. API returns `202`, `ai_status=queued`.
- [ ] 5. Worker moves it to `indexed`.
- [ ] 6. Index status returns meaningful description + keywords.
- [ ] 7. NL query returns the PDF with a match percentage.
- [ ] 8. Unrelated query does not return it above threshold.
- [ ] 9. User B cannot see/search/download/mutate/infer the file.
- [ ] 10. A uploads changed content as version 2.
- [ ] 11. Search uses version 2 as current.
- [ ] 12. Restoring version 1 creates version 3.
- [ ] 13. Trash removes it from lists + AI results.
- [ ] 14. Restore returns it to lists + search.
- [ ] 15. Purge deletes vectors, metadata, all stored objects.
- [ ] 16. Logout revokes the current token.
- [ ] 17. All tests + Pint pass.

---

**Estimated total:** ~12–20 focused dev days. After the Definition of Done (roadmap §19),
proceed to Flutter integration on branch `feature/functional-smart-backup` (roadmap §20).
