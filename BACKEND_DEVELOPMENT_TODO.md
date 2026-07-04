# SmartBackup Backend — Complete Development TODO

**Derived from:** `BACKEND_DEVELOPMENT_ROADMAP.md` and `DATABASE_CLASS_DIAGRAM_SPEC.txt`
**Created:** 2026-07-01
**Repo state at start:** Fresh Laravel 12 skeleton (single `initial commit`). Only the
default `User` model exists. Sanctum is **not** installed, there is **no** `/api/v1`,
and no domain migrations/models/controllers exist yet.

## Current status (updated 2026-07-01)

- **Stack:** Laravel 12 · Sanctum · **MySQL 8** · database queue · **no Docker** (basic local setup).
- **Search design:** embeddings stored as JSON; cosine similarity computed in the application layer.
- **Done:** ✅ **All Phases 0–8 complete** — the tested backend prototype is finished.
- **AI:** providers behind contracts; **real provider is Google Gemini** (`AI_PROVIDER=gemini`, OpenAI fallback); `AI_PROVIDER=fake` (deterministic) in tests/CI; embeddings stored as JSON, cosine similarity in-app; hybrid semantic+lexical search.
- **Health check:** 146 tests pass (SQLite in-memory) incl. the full §18 acceptance scenario, Pint passes, `migrate:fresh` runs cleanly on local MySQL 8.0.41; CI verifies fresh migrations against `mysql:8`.
- **Handoff:** OpenAPI 3.1 spec + runnable `.http` collection + demo seeder + README.
- **Branch:** `feature/prototype-backup-api`. Working tree has uncommitted changes (not yet committed).
- **▶ Next up:** Flutter integration on `feature/functional-smart-backup` (roadmap §20).

## How to use this file

- Work top to bottom; phases are ordered by dependency.
- Check a box only when its code **and** its tests pass (`php artisan test` + `pint`).
- Each phase ends with the roadmap's exit criteria — do not advance until they hold.
- Legend: `[ ]` not started · `[~]` in progress · `[x]` done.

---

## ⚠️ Phase 0 — Decisions & infrastructure (0.5–1 day)

### Database & infrastructure decision (revised 2026-07-01)
**Decision:** Use **MySQL 8** with a **basic local setup (PHP, Composer, MySQL,
`php artisan serve`) — no Docker.** This reverses the earlier PostgreSQL/pgvector +
Docker direction that was implemented in commits `006b189` / `b68d20d`.
Because MySQL has no `pgvector`, embeddings are stored as JSON and cosine
similarity is computed in the application layer (see Phase 5/6).

- [x] Confirm MySQL is available locally (workstation already has MySQL; `.env`
  originally targeted `smartbackup` on `root`).
- [x] Fix `APP_NAME` / `APP_URL`.

### ✅ Code reverted to MySQL + no Docker (applied 2026-07-01)
- [x] `.env` + `.env.example`: `DB_CONNECTION=mysql`, `DB_PORT=3306`, MySQL creds.
- [x] Removed the pgvector-extension migration (`..._enable_vector_extension.php`).
- [x] Deleted Docker artifacts: `compose.yaml`, `docker/`, `.dockerignore`.
- [x] Updated CI (`.github/workflows/backend.yml`): `mysql:8` service; `pdo_mysql`.
- [x] Updated `README.md`: MySQL requirements + basic setup; Docker section removed.
- [x] Updated `docs/architecture/PHASE_0_DECISIONS.md`: MySQL + app-side similarity.
- [x] Removed `tests/Feature/Infrastructure/PostgresVectorExtensionTest.php`.
- [x] Verified: connects to local MySQL 8.0.41, `php artisan migrate` applies
  cleanly, 13 tests pass, Pint passes.

### Product/config decisions to lock in
- [x] Choose AI provider + models (description model, embedding model, embedding
  **dimensions**). Record them in config, not just `.env`.
- [x] Confirm `AI_MAX_FILE_BYTES` = 10 MB and the normal upload cap (default policy 500 MB).
- [x] Confirm the initial supported MIME set (text, markdown, PDF-with-text, DOCX, CSV, JSON).
- [x] Confirm consent wording and the "server-readable, not E2E" encryption decision.
- [x] Create implementation branch: `feature/prototype-backup-api`.
- [x] Assemble a non-sensitive sample corpus + 10–20 expected search queries for evaluation.

**Exit:** decisions recorded; MySQL reachable; sample corpus exists.

**Phase 0 status:** Complete on 2026-07-01. Revised the same day from
PostgreSQL/pgvector + Docker to **MySQL + basic setup (no Docker)**, and the code
reverts above were applied and verified.

---

## Phase 1 — API foundation (1–2 days)

- [x] Run `php artisan install:api` (installs Sanctum + `routes/api.php`).
- [x] Publish/verify the `personal_access_tokens` migration.
- [x] Create `routes/api.php` with a `/api/v1` route group and register it in `bootstrap/app.php`.
- [x] Configure the database connection (`mysql`); no vector extension migration needed.
- [x] Add `config/smartbackup.php` (or `config/ai.php`) for all AI/search knobs
      (`AI_ENABLED`, provider, models, dimensions, limits, weights, thresholds, timeouts, attempts).
- [x] Boot-time guard: assert the configured embedding dimension is consistent (and equals `AI_DATABASE_VECTOR_DIMENSIONS`) and search weights total 1.0.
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
- [x] Add Pint config + a CI workflow running Pint and PHPUnit. CI DB service is `mysql:8`.
- [x] ~~Docker Compose~~ Removed by decision — basic setup, no Docker.

**Exit:** health/capabilities tested; migrations run from empty DB; `auth:sanctum` protects a sample route.

**Phase 1 status:** Complete on 2026-07-01 (health/capabilities, response
envelopes, request IDs, config, module dirs). Now on **MySQL, no Docker**:
13 tests pass locally (SQLite in-memory), Pint passes, and `php artisan migrate`
runs cleanly against local MySQL 8. CI verifies fresh migrations against `mysql:8`.

---

## Phase 2 — Authentication & account (1–2 days)

### Migrations / models
- [x] Extend `users`: `public_id` (UUID, unique), `ai_indexing_consent` (bool, default false),
      `ai_consent_at` (nullable). Case-insensitive `email` unique via `utf8mb4_unicode_ci`
      (no functional `lower(email)` index needed on MySQL).
- [x] `User` model: `getRouteKeyName()=public_id`, `public_id` auto-generated on create,
      consent helpers (`grantAiConsent`, `revokeAiConsent`, `hasAiConsent`), `revokeAllTokens()`,
      `MustVerifyEmail`. _Relations to backup models deferred to Phase 3+ (models don't exist yet)._

### Endpoints (§11.2) — all public ones rate-limited separately
- [x] `POST /auth/register` (public, `201`) — creates account, issues device token, records consent.
- [x] `POST /auth/login` (public, `200`) — validates credentials, issues device token.
- [x] `POST /auth/forgot-password` (public, `202`) — no account-existence disclosure.
- [x] `POST /auth/reset-password` (public, `200`) — revokes existing tokens on reset.
- [x] `POST /auth/email/verification-notification` (`202`).
- [x] `POST /auth/logout` (`204`) — revoke current token.
- [x] `POST /auth/logout-all` (`204`) — revoke all tokens.
- [x] `GET /me` (`200`) / `PATCH /me` (`200`) — profile + allowed preferences (name, consent).
- [x] `PATCH /me/password` (`204`) — requires current password; revokes other tokens.
- [x] `DELETE /me` (`202`) — revokes tokens + dispatches `DeleteAccount` job (extends in Phase 8).
- [x] `GET /me/devices` (`200`) — list tokens, never token values; flags the current device.
- [x] `DELETE /me/devices/{tokenId}` (`204`) — revoke one device token (owner-scoped → 404 otherwise).
- [x] Form requests + `UserResource`/`DeviceTokenResource` for all of the above.
- [x] Rate limiters for register / login / forgot-password / reset-password.

**Exit:** ✅ every §11.2 endpoint tested; a token cannot read/revoke another user's account or devices.

**Phase 2 status:** Complete on 2026-07-01. Added `INVALID_CREDENTIALS` error code and
central `ModelNotFoundException` → 404 mapping. 44 tests pass (31 new), Pint clean,
migration applies on MySQL. _Deferred: `User` relations land with their models (Phase 3+);
the `DeleteAccount` job gains file/vector cleanup in Phase 8._

---

## Phase 3 — Backup domain: policy & sessions (1–2 days)

### Enums
- [x] `BackupFrequency`, `BackupNetwork`, `StorageDestination`, `BackupSessionStatus`,
      `FileCategory`, `AiIndexingStatus` (backed enums; `BackupSessionStatus` carries the transition map).

### `backup_policies` (one per user)
- [x] Migration with all columns + checks (`battery 0–100`, `maximum_file_bytes > 0`,
      JSON columns, `UNIQUE(user_id)`). CHECK constraints are MySQL-only; SQLite tests rely on request validation.
- [x] Model methods: `replaceSettings`, `includesCategory`, `excludesPath`,
      `permitsFile`, `shouldRequestAiIndexing`. Full in-memory defaults so fresh policies serialize correctly.
- [x] `GET /backup-policy` (`200`, effective policy — created on first read) / `PUT /backup-policy` (`200`).

### `backup_sessions`
- [x] Migration: unsigned counters (enforce `>= 0`), status, timestamps, `UNIQUE(user_id, client_session_id)`.
- [x] Model state machine: `canTransitionTo`/`transitionTo`, `startProcessing`,
      `recordSuccessfulUpload`, `recordFailedUpload`, `complete`, `markPartial`,
      `fail`, `cancel`, `reopenForRetry` (failed/partial only), `completionPercentage`, `scopeForUser`.
- [x] `POST /backup-sessions` (`201`; `200` replay, idempotent via `client_session_id`).
- [x] `GET /backup-sessions` (`200`, paginated `page[number]`/`page[size]` + `filter[status]`).
- [x] `GET /backup-sessions/{session}` (`200`).
- [x] `POST /backup-sessions/{session}/complete` (`202`).
- [x] `POST /backup-sessions/{session}/cancel` (`200`).
- [x] `POST /backup-sessions/{session}/retry` (`202`).
- [x] `public_id` route keys; sessions resolved **owner-scoped in-query** (roadmap §14) → 404 for others,
      which enforces ownership without a separate Gate policy (no existence leak).

**Exit:** ✅ sessions open/complete/cancel/list/retry; invalid transitions return `409` (`CONFLICT`);
idempotent create tested; cross-user access returns 404.

**Phase 3 status:** Complete on 2026-07-01. Added `InvalidStateTransitionException` → 409 `CONFLICT`
mapping and `User` `backupPolicy`/`backupSessions` relations. 67 tests pass (23 new, incl. unit tests
for the state machine + policy logic), Pint clean, `migrate:fresh` verified on MySQL.
_Note: `BackupSession::versions()` + upload counters wire up in Phase 4._

---

## Phase 4 — Private file CRUD & versioning (2–3 days)

### Migrations / models
- [x] `files` — spec §8.5: all columns, SoftDeletes, `UNIQUE(user_id, client_file_id)`,
      scopes (`forUser`, `inCategory`) + mutators (`rename`, `moveTo`, trash, version stats).
- [x] `file_versions` — spec §8.6: immutable copies, all uniques (`version_number`,
      `client_upload_id`, `storage_key`), `ai_status` cast.
- [x] Separate migration for the **circular** `files.latest_version_id` FK (MySQL only; SQLite skips).
- [x] `FileVersion` AI-status helpers (`queueForIndexing`, `markAiSkipped`, `markAiFailed`,
      `markIndexed`, `hasSameContentAs`, `scopeWithAiStatus`, `isCurrent`).
- [x] `idempotency_keys` table + model (schema ready; generic replay middleware deferred to Phase 8).
- [x] Factories for `files` and `file_versions`.

### Services
- [x] `FileStorageService` — server-generated keys, store/copy/stream/delete, refuses unmanaged keys.
- [x] `FileVersionService` — create logical file + immutable version; store-then-DB with orphan cleanup on failure.
- [x] `RelativePath` normalization util — rejects `../`/`.`/null-byte traversal; display-only.
- [x] Server-side storage key: `backups/{user_public_id}/{file_public_id}/v{n}/{random}`.

### Upload (§11.5, §12.1)
- [x] `POST /backup-sessions/{session}/files` (multipart, `202`).
  - [x] Validate metadata + **server-detected** MIME (`getMimeType`); category via `FileCategory::fromMimeType`.
  - [x] Recompute SHA-256 + size server-side; reject checksum mismatch (`CHECKSUM_MISMATCH`).
  - [x] DB transaction: upsert logical file, create immutable version, bump session counters.
  - [x] Store object first; delete the orphan if the DB transaction fails.
  - [x] Determine AI eligibility → initial `ai_status`. _`IndexFileVersion` dispatch wired in Phase 5._
  - [x] Idempotency by `client_upload_id` returns the original result (`200`).

### File metadata & trash (§11.6)
- [x] `GET /files` (`200`) — pagination + filters (`status`, `category`, `trash`,
      `ai_status`, `modified_after`, `path_prefix`, lexical `query`) + `-created_at` sort.
- [x] `GET /files/{file}` (`200`) · `PATCH /files/{file}` (`200`, rename/normalize path).
- [x] `DELETE /files/{file}` (`204`, trash) · `POST /files/{file}/restore` (`200`).
- [x] `DELETE /files/{file}/purge` (`202`) — async `PurgeFile` job (objects + metadata + versions).
- [x] `GET /files/{file}/download` (`200`) — authorized stream; `storage_key`/`disk` never serialized.

### File versions (§11.7)
- [x] `GET /files/{file}/versions` (`200`) · `GET .../versions/{version}` (`200`) · `.../download` (`200`).
- [x] `POST .../versions/{version}/restore` (`201`) — **copies old → new latest version** (audit trail preserved).
- [x] `DELETE .../versions/{version}` (`202`) — current version cannot be deleted (`409`); async `DeleteStoredFile`.
- [x] Ownership enforced **in queries** (owner-scoped resolve → 404), not post-load.
- [x] Storage fakes + end-to-end feature tests.

**Exit:** ✅ ownership isolation proven; duplicate `client_upload_id` doesn't duplicate versions;
version restore creates a new latest version; `storage_key`/paths never leak.

**Phase 4 status:** Complete on 2026-07-01. Added error codes `CHECKSUM_MISMATCH`,
`UNSUPPORTED_FILE_TYPE`, `UPLOAD_TOO_LARGE` (+ `PostTooLargeException` → 413) and the
`NewVersionData` DTO. 95 tests pass (28 new), Pint clean, `migrate:fresh` verified on MySQL
(circular FK). _Note: `IndexFileVersion` dispatch + `idempotency_keys` middleware come in Phase 5/8._

---

## Phase 5 — Text extraction & AI indexing (2–4 days)

### Contracts / DTOs
- [x] `Contracts/Files/TextExtractor`, `Contracts/Ai/DescriptionGenerator`, `Contracts/Ai/EmbeddingProvider`.
- [x] DTOs: `ExtractedDocument`, `FileDescription`, `EmbeddingVector` (+ `Support/Vector` for cosine).

### Extraction & eligibility
- [x] Extractors: plain text/markdown/CSV/JSON (`PlainTextExtractor`), DOCX (`WordDocumentExtractor`
      via ZipArchive), PDF (`PdfDocumentExtractor` via `smalot/pdfparser`).
- [x] `FileTextExtractionService` routes MIME → extractor.
- [x] `FileEligibilityService` (§7.2): consent + requested + supported MIME + size ≤ limit;
      empty text → `empty_content` fail; same content+model reused (dedup) in the job.
- [x] Content normalization: force UTF-8, strip control chars, collapse whitespace, cap at `AI_MAX_EXTRACTED_CHARACTERS`.

### Vector storage (MySQL — JSON embeddings, app-side similarity)
- [x] `file_content_indexes` migration (§8.7) — embedding as `JSON`, `UNIQUE(file_version_id)`,
      `content_hash` idx. Model `$table` pinned (Laravel pluralizes "index" → "indices").
- [x] `file_content_chunks` migration (§8.8) — embedding as `JSON`, `UNIQUE(index_id, sequence)`.
- [x] No native vector index. `Support/Vector::cosineSimilarity` + `cosineSimilarityTo`, `replaceChunks`, `usesModel`.

### Providers
- [x] `OpenAiEmbeddingProvider` / `OpenAiDescriptionGenerator` behind the interfaces (Laravel HTTP client, no SDK).
- [x] **Fake** deterministic providers (bag-of-words embeddings → predictable ordering for Phase 6).
- [x] `AiServiceProvider` binds by `AI_PROVIDER`; `AI_PROVIDER=fake` in phpunit + CI.

### Indexing job (§12.2)
- [x] `IndexFileVersion` job (queue `ai`), idempotent, `WithoutOverlapping` guard.
  - [x] Early return if already indexed / same content hash + model.
  - [x] Re-check consent, existence, MIME, size (owner via `file.user`).
  - [x] Status flow: `extracting → describing → embedding → indexed` (+ timestamp).
  - [x] Structured description (`description`, `keywords`, `language`) with validation.
  - [x] Bounded chunking; batch embeddings; upsert index + chunks in one transaction.
  - [ ] ~~Emit file-indexed notification~~ — deferred to Phase 7 (notifications land there).
  - [x] Failure: stable code + sanitized message; `Permanent` → mark `failed` (no retry);
        `Transient` → rethrow for backoff, `failed()` marks it; no partial vectors persisted.
- [x] `FileIndexingService` owns all state transitions.

### Endpoints (§11.8)
- [x] `GET /files/{file}/index-status` (`200`).
- [x] `POST /files/{file}/reindex` (`202`) — re-checks consent/eligibility; server picks model.
- [x] `DELETE /files/{file}/index` (`202`) — removes description/chunks/vectors, keeps backup.

**Exit:** ✅ supported files index via fake provider (description/keywords/embedding/chunks);
unsupported/oversized/empty/non-consented get correct skip/fail status; retries don't duplicate.

**Phase 5 status:** Complete on 2026-07-02. Added `smalot/pdfparser` dependency, `Permanent`/`Transient`
indexing exceptions, and wired `IndexFileVersion` dispatch into upload (after commit, when queued).
110 tests pass (15 new), Pint clean, `migrate:fresh` verified on MySQL. _Deferred: file-indexed
notification → Phase 7._

---

## Phase 6 — Semantic / hybrid search (2–3 days)

- [x] `FileSearchService`: normalize/validate query + filters; `SearchParameters` DTO.
- [x] Embed one query (only content sent to provider); **owner-scoped** candidate retrieval
      (join files/versions with `user_id` + `latest_version_id` in the query), cosine in-app.
- [x] Lexical scoring over filename / relative_path / description / keywords, normalized to [0,1].
- [x] Score blend (config weights): `semantic*0.85 + lexical*0.15`; `match_percentage = round(score*100,1)`.
- [x] Merge chunk hits (best chunk → snippet + semantic max) → one result per file; **latest version only**; exclude trash.
- [x] Apply `minimum_match_percentage` / `AI_SEARCH_MIN_SCORE`; omit low-quality matches.
- [x] Query-embedding cache keyed by normalized query + embedding model (300s TTL).
- [x] Per-user `ai-search` rate limit (30/min).
- [x] Response with `match_percentage`, `match_type`, description, safe snippet,
      matched keywords, `download_url`, and the `score_notice`.
- [x] `search_queries` table + model; record `result_count`, `duration_ms`, `top_score`.
- [x] Endpoints (§11.9):
  - [x] `POST /ai/search` (`200`).
  - [x] `GET /ai/search-history` (`200`, paginated).
  - [x] `DELETE /ai/search-history` (`204`).
  - [x] `DELETE /ai/search-history/{search}` (`204`).
- [x] Generic safe error when provider unavailable (`AI_UNAVAILABLE`, 503; no provider details leaked).
- [x] Evaluate against sample corpus (ranking assertions with fake embeddings).

**Exit:** ✅ expected files rank above unrelated ones (corpus eval); deleted/other-user/older-version
files never appear; results include percentage, description, safe snippet, download endpoint.

**Phase 6 status:** Complete on 2026-07-03. Added `AI_UNAVAILABLE` error code + `ai-search` limiter.
126 tests pass (16 new: ranking, threshold, trash/latest-version/ownership exclusion, history CRUD,
provider outage, corpus evaluation), Pint clean, `migrate:fresh` verified on MySQL. _Note: fake
bag-of-words embeddings make ordering predictable; a real provider is expected to rank targets #1._

---

## Phase 7 — Dashboard, storage, recommendations, notifications (1–2 days)

- [x] `notifications` table (Laravel DB notifications) + classes: `FileIndexed`, `IndexingFailed`,
      `BackupCompleted`, `BackupFailed`, `RestoreCompleted` (stable `databaseType` strings).
- [x] Emit points: indexing success/permanent-fail + final `failed()`; session complete (partial→failed);
      version restore. _This also fulfils the file-indexed notification deferred from Phase 5._
- [x] `GET /dashboard` (`200`) — protected/pending/failed/not-indexed counts, storage, health score, recent activity.
- [x] `GET /storage` (`200`) — bytes + file counts by category and destination (all `cloud` in prototype).
- [x] `GET /recommendations` (`200`) — **deterministic rules only** (unindexed docs, failed indexing,
      duplicates by checksum); only rules with count > 0; no generative tokens.
- [x] Notification endpoints (§11.11):
  - [x] `GET /notifications` (`200`, `filter[unread]`, paginated, `unread_count` meta).
  - [x] `PATCH /notifications/{notification}` (`200`, `read` boolean).
  - [x] `POST /notifications/mark-all-read` (`204`).
  - [x] `DELETE /notifications/{notification}` (`204`).

**Exit:** ✅ all aggregate values derive from real records (`InsightsService` over active files + current versions).

**Phase 7 status:** Complete on 2026-07-03. Also switched the real AI provider to **Google Gemini**
(`GeminiEmbeddingProvider`/`GeminiDescriptionGenerator` behind the contracts; `AI_PROVIDER=gemini` default;
OpenAI kept as a fallback; tests/CI stay on `fake`). 141 tests pass (15 new), Pint clean,
`migrate:fresh` verified on MySQL.

---

## Phase 8 — Hardening & API handoff (2–3 days)

- [x] Authorization + validation: every user-owned resource resolved owner-scoped in-query
      (→ 404, no existence leak); all writes use form-request validation.
- [x] Rate limiters on login / upload (`file-upload`) / reindex (`ai-reindex`) / search (`ai-search`);
      search rate-limit + provider-outage tests.
- [x] `DeleteAccount` job: deletes stored objects + tokens + notifications, then cascades
      policy/sessions/files/versions/indexes/chunks/search-history/idempotency (test asserts all).
- [x] `smartbackup:clean-orphaned-storage` + `smartbackup:prune-idempotency-keys` commands, scheduled daily/hourly.
- [x] Sensitive data never logged (no content/tokens/keys/paths); prod errors sanitized via `ApiExceptionRenderer`.
- [x] CORS restricted via `config/cors.php` + `CORS_ALLOWED_ORIGINS`.
- [x] `pint` clean + full `php artisan test` green (146 tests).
- [x] OpenAPI 3.1 spec (`docs/api/openapi.yaml`, 41 paths) with envelopes, error codes, examples.
- [x] Runnable API collection (`docs/api/collection.http`).
- [x] `DemoSeeder` — demo account + 3 sample files (non-personal), indexed offline with `AI_PROVIDER=fake`.
- [x] README: setup, migrations, `queue:work --queue=ai,default`, `schedule:work`, AI config, test commands.

**Exit:** ✅ fresh dev can run API + worker + DB + tests from README; the full §18 acceptance
scenario passes (`AcceptanceTest`, 41 assertions); the API contract is documented and frozen for Flutter.

**Phase 8 status:** Complete on 2026-07-03. Also improved version-restore to **copy the source's
content index** so a restored version is immediately searchable (no provider call). 146 tests pass
(5 new incl. the end-to-end acceptance test), Pint clean, `migrate:fresh` verified on MySQL.

**🎉 Backend prototype complete — all Phases 0–8 done.** Next: Flutter integration on
`feature/functional-smart-backup` (roadmap §20).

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
- [ ] Integration: application-side cosine similarity vs fixtures; storage adapter;
      queued job chain with fake providers; password-reset mail via fakes.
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
