# SmartBackup Prototype Backend Development Roadmap

**Status:** Proposed implementation plan  
**Prepared:** 2026-06-30  
**Updated:** 2026-07-01 — Database is MySQL 8 (not PostgreSQL/pgvector). Embeddings are stored as JSON and compared in the application layer. Local setup is basic (PHP, Composer, MySQL); no Docker.  
**Backend repository:** `smartbackup_backend`  
**Mobile integration branch:** `feature/functional-smart-backup` in `Charone-IT/smartbackup`

## 1. Goal

Build a working Laravel API prototype that proves the two central SmartBackup
ideas:

1. Authenticated users can upload, list, version, download, restore, and delete
   backed-up files.
2. Eligible low-weight files are processed asynchronously. Their readable
   content is extracted, summarized, converted into semantic embeddings, and
   indexed so a natural-language search can return matching files with a
   relevance percentage.

The backend should be complete and tested before the Flutter app is connected
to it.

## 2. Prototype success criteria

The backend prototype is successful when this flow works through documented API
requests:

1. A user registers and receives a mobile API token.
2. The user creates a backup session.
3. The user uploads a supported file of 10 MB or less.
4. The API stores the file privately and immediately returns an accepted
   response.
5. A queue worker extracts text, generates a description and keywords, creates
   embeddings, and marks the file as indexed.
6. The user submits a natural-language search.
7. The API returns only that user's matching, non-deleted files, ordered by
   relevance, with a `match_percentage`, explanation, and authorized download
   endpoint.
8. The user can upload a newer version, restore an older version, move a file to
   trash, restore it, or permanently delete it.
9. API feature tests cover authorization, ownership isolation, validation,
   uploads, versioning, indexing, and search.

Target prototype performance:

- Normal JSON endpoints: under 500 ms at the 95th percentile in local testing.
- Search endpoint: under 2 seconds for the prototype dataset, including query
  embedding generation.
- A supported small file becomes searchable within 60 seconds while a queue
  worker is running.
- An upload API response does not wait for AI processing.

## 3. Scope

### 3.1 Required for the backend-first prototype

- Versioned REST API under `/api/v1`.
- Registration, login, logout, password reset, profile, and device-token
  management.
- Per-user authorization for every private resource.
- Private file upload and download.
- File metadata CRUD, trash, permanent deletion, and file versioning.
- Backup sessions and backup policy storage.
- Asynchronous AI indexing with explicit statuses and retry support.
- Semantic and lexical file search.
- Storage/dashboard summary endpoints.
- Notifications produced from backup/indexing events.
- OpenAPI documentation and a runnable API collection.
- Automated tests and reproducible local deployment.

### 3.2 Deferred until after the prototype

- Actual mobile background scheduling and Android/iOS file discovery.
- Resumable multipart upload for very large files.
- OCR for scanned PDFs and images.
- Audio/video transcription.
- Archive extraction.
- Cross-user sharing and collaborative folders.
- Billing, cloud plans, and storage purchases.
- Multi-region storage and disaster recovery.
- Production-grade malware scanning infrastructure.
- On-device vector search.

## 4. Core technical decisions

| Area | Prototype decision | Reason |
|---|---|---|
| Framework | Laravel 12 on PHP 8.2+ | Already installed in the repository |
| API auth | Laravel Sanctum bearer tokens | Official Laravel approach for first-party mobile clients |
| Database | MySQL 8 | Already available locally; simplest setup. Embeddings are stored as JSON and cosine similarity is computed in the application layer for the prototype |
| File storage | Laravel private local disk in development; S3/MinIO-compatible disk in deployment | Keeps storage behind authorization and allows a later driver change |
| Async processing | Laravel database queue initially | Already configured and sufficient for the prototype |
| AI design | Provider interfaces for description generation and embeddings | Avoids coupling domain logic to one vendor |
| Search | Hybrid semantic and lexical ranking | Semantic matching plus reliable filename/keyword matching |
| API schema | JSON, UUID public identifiers, `/api/v1` | Stable mobile contract without exposing sequential database IDs |
| Documentation | OpenAPI 3.1 plus an importable API collection | Makes later Flutter integration predictable |

### 4.1 Why embeddings should perform the comparison

The generated description is useful metadata, but asking a generative model to
compare the search query against every stored description would become slow and
expensive. Instead:

1. Generate and store a useful description and keywords once.
2. Generate and store an embedding vector for the description and any useful
   content chunks.
3. Generate one embedding for each search query.
4. Retrieve the user's candidate embeddings (owner-scoped, latest-version,
   non-trashed) and compute cosine similarity in the application layer to rank
   the closest records.
5. Blend semantic similarity with a small lexical score from filename,
   description, and keywords.

This preserves the proposed user experience while making search fast,
repeatable, and scalable.

### 4.2 Meaning of the percentage

`match_percentage` is a normalized relevance score, not a statistical
probability that the file is correct.

For the first implementation:

```text
semantic_score = clamp(1 - cosine_distance, 0, 1)
lexical_score  = normalized filename/description/keyword match in [0, 1]
final_score    = (semantic_score * 0.85) + (lexical_score * 0.15)
match_percentage = round(final_score * 100, 1)
```

The weights and minimum threshold must be configuration values and should be
calibrated with a small test dataset. The API should omit results below the
configured minimum score instead of showing misleading low-quality matches.

## 5. Privacy and encryption decision

The current mobile design says files use end-to-end encryption, while the
proposed server-side AI must read file content. Those two properties cannot both
be true for the same file: if only the user's device can decrypt a file, neither
the SmartBackup server nor an external AI provider can read it.

For the prototype:

- Use HTTPS/TLS in transit.
- Keep uploaded files on a private storage disk.
- Enable encryption at rest on the deployment volume or object-storage bucket.
- Use server-side encryption keys, not a claim of true end-to-end encryption.
- Require an `ai_indexing_consent` setting before content is sent to an AI
  provider.
- Clearly mark files as `indexed`, `skipped`, or `not_consented`.
- Never place extracted content, signed download URLs, tokens, or AI provider
  payloads in application logs.
- Store the generated description, keywords, compact search snippets, and
  vectors. Do not retain the complete extracted text unless a later requirement
  explicitly needs it.
- Make AI indexing removable with an authenticated endpoint.

If true end-to-end encryption becomes mandatory later, AI extraction and
embedding generation must move onto the trusted client before encryption.

## 6. Proposed architecture

```mermaid
flowchart LR
    M[Flutter mobile app] -->|Bearer token + HTTPS| API[Laravel /api/v1]
    API --> AUTH[Sanctum authentication]
    API --> DB[(MySQL)]
    API --> STORE[(Private file storage)]
    API --> Q[(Laravel queue)]
    Q --> EXTRACT[Text extraction]
    EXTRACT --> DESC[Description generator]
    DESC --> EMBED[Embedding provider]
    EMBED --> DB
    API --> SEARCH[Hybrid search service]
    SEARCH --> DB
    SEARCH --> M
```

### 6.1 Backend modules

Keep controllers thin and group implementation by responsibility:

```text
app/
  Contracts/
    Ai/DescriptionGenerator.php
    Ai/EmbeddingProvider.php
    Files/TextExtractor.php
  DTOs/
  Enums/
  Http/
    Controllers/Api/V1/
    Requests/Api/V1/
    Resources/Api/V1/
  Jobs/
    IndexFileVersion.php
    DeleteStoredFile.php
  Models/
  Policies/
  Services/
    Ai/
    Backup/
    Files/
    Search/
```

Recommended service boundaries:

- `FileStorageService`: validates generated storage keys and stores/streams
  private files.
- `FileVersionService`: creates logical files and immutable versions.
- `FileEligibilityService`: decides whether a version can be AI-indexed.
- `FileTextExtractionService`: routes supported MIME types to extractors.
- `FileIndexingService`: description, keywords, chunking, embeddings, state
  transitions, and retries.
- `FileSearchService`: query embedding, owner-scoped candidate retrieval,
  application-side cosine ranking, lexical scoring, thresholding, and response
  explanation.
- `BackupSessionService`: session totals, completion, failure, and retry rules.

## 7. Supported files and AI eligibility

### 7.1 Initial supported types

Start with formats that can be extracted reliably without OCR:

| Type | MIME examples | AI indexing |
|---|---|---|
| Plain text/Markdown | `text/plain`, `text/markdown` | Yes |
| PDF containing text | `application/pdf` | Yes |
| Word document | `application/vnd.openxmlformats-officedocument.wordprocessingml.document` | Yes |
| CSV | `text/csv` | Yes |
| JSON | `application/json` | Yes |
| Images | `image/jpeg`, `image/png`, `image/heic` | Back up, but skip AI in phase one |
| Video/audio | Common media MIME types | Back up, but skip AI |
| Archives/executables | ZIP, RAR, APK, EXE and similar | Back up only if allowed; never extract in the prototype |

### 7.2 Eligibility rules

A file version is AI eligible only when all are true:

- The authenticated user enabled AI indexing.
- The upload requested indexing.
- The server-detected MIME type is supported.
- Size is at or below `AI_MAX_FILE_BYTES`, initially 10 MB.
- It is not an archive or executable.
- Extracted text is non-empty.
- The checksum has not already been indexed for the same user and model.

Files larger than the AI limit may still be backed up if they are within the
normal upload limit. Their AI status becomes `skipped_size`.

## 8. Data model

Use internal numeric primary keys for efficient relationships and UUID/ULID
`public_id` values in API responses.

### 8.1 `users`

Extend the existing Laravel table:

- `id`
- `public_id`
- `name`
- `email`
- `email_verified_at`
- `password`
- `ai_indexing_consent` boolean
- `ai_consent_at` nullable timestamp
- timestamps

### 8.2 `personal_access_tokens`

Created by Sanctum. Use the token name for the recognizable mobile device name.

### 8.3 `backup_policies`

One policy per user for the prototype:

- `id`, `public_id`, `user_id`
- `frequency`: `realtime`, `daily`, `weekly`, `manual`
- `network`: `wifi`, `any`
- `minimum_battery_percent`
- `destination`: `cloud`
- `maximum_file_bytes`
- `included_types` JSONB
- `excluded_paths` JSONB
- `ai_indexing_enabled`
- timestamps

The server stores policy preferences. The mobile app is responsible for
enforcing network, battery, and schedule conditions when it eventually performs
background discovery.

### 8.4 `backup_sessions`

- `id`, `public_id`, `user_id`
- `client_session_id` for idempotency
- `status`: `open`, `processing`, `completed`, `partial`, `failed`, `cancelled`
- `started_at`, `completed_at`
- `files_discovered`, `files_uploaded`, `files_failed`
- `bytes_uploaded`
- `error_summary` nullable
- timestamps

### 8.5 `files`

Represents one logical file across versions:

- `id`, `public_id`, `user_id`
- `client_file_id` nullable stable identifier from the device
- `name`
- `relative_path` normalized display path, never a server path
- `extension`
- `mime_type`
- `category`: `document`, `image`, `video`, `audio`, `archive`, `other`
- `latest_version_id` nullable
- `version_count`
- `deleted_at` for trash
- timestamps

Unique constraints should prevent duplicate active logical records for the same
user/client file identity.

### 8.6 `file_versions`

Immutable backup copies:

- `id`, `public_id`, `file_id`, `backup_session_id`
- `version_number`
- `disk`
- `storage_key` generated by the server
- `original_name`
- `server_mime_type`
- `size_bytes`
- `sha256`
- `source_modified_at` nullable
- `ai_status`: `not_requested`, `queued`, `extracting`, `describing`,
  `embedding`, `indexed`, `skipped_type`, `skipped_size`, `not_consented`,
  `failed`
- `ai_failure_code`, `ai_failure_message` nullable and sanitized
- `indexed_at` nullable
- timestamps

Unique constraints:

- `(file_id, version_number)`
- An idempotency rule based on `(file_id, sha256)` or
  `(user_id, client_upload_id)`.

### 8.7 `file_content_indexes`

One summary index per indexed version:

- `id`, `file_version_id`
- `description` text
- `keywords` JSONB
- `language`
- `embedding` JSON-encoded float array of a configured dimension (stored in a
  `JSON`/`LONGTEXT` column; MySQL has no native vector type in the prototype)
- `description_model`
- `embedding_model`
- `content_hash`
- `provider_request_id` nullable
- `input_tokens` nullable
- `indexed_at`
- timestamps

### 8.8 `file_content_chunks`

Optional but recommended for better matching inside longer documents:

- `id`, `file_content_index_id`
- `sequence`
- `snippet` text containing a compact safe excerpt
- `embedding` JSON-encoded float array
- `embedding_model`
- timestamps

Rank chunks by application-side cosine similarity for the prototype. Revisit a
native vector index (for example MySQL vector features on a newer server, or a
dedicated vector store) only if the dataset outgrows in-memory ranking.

### 8.9 `search_queries`

- `id`, `public_id`, `user_id`
- `query`
- `filters` JSONB
- `result_count`
- `duration_ms`
- `top_score` nullable
- timestamps

Query embeddings do not need permanent storage for the prototype.

### 8.10 `notifications`

Use Laravel's database notification table or a dedicated equivalent:

- `id`, `user_id`
- `type`
- `data` JSONB
- `read_at`
- timestamps

Events include backup completed/failed, file indexed, indexing failed, and
restore completed.

## 9. State machines

### 9.1 Backup session

```text
open -> processing -> completed
                  -> partial
                  -> failed
open/processing -> cancelled
failed/partial -> processing (retry)
```

### 9.2 AI indexing

```text
not_requested -> queued -> extracting -> describing -> embedding -> indexed
                         -> skipped_type
                         -> skipped_size
                         -> not_consented
                         -> failed -> queued (manual retry)
```

All transitions should be performed in one service and tested. Jobs must be
idempotent so a retry cannot create duplicate indexes or versions.

## 10. API conventions

- Base URL: `/api/v1`
- Request/response media type: `application/json`, except multipart uploads and
  streamed downloads.
- Authentication: `Authorization: Bearer <token>`.
- Public IDs: UUID/ULID strings.
- Times: UTC ISO 8601 strings.
- Pagination: `page[number]` and `page[size]`, with a maximum page size of 100.
- Sorting: `sort=-created_at` or resource-specific documented fields.
- Filtering: `filter[status]=indexed`.
- Idempotent writes: accept `Idempotency-Key` for registration, backup session
  creation, uploads, and restore actions.
- Optimistic consistency: successful upload returns `202 Accepted` while AI
  indexing continues.
- Downloads: authorized controller streams or temporary URLs; never expose
  `storage_key` or a physical server path.

### 10.1 Success envelope

```json
{
  "data": {},
  "meta": {
    "request_id": "01J..."
  }
}
```

Collection responses also include pagination links and metadata.

### 10.2 Error envelope

```json
{
  "message": "The given data was invalid.",
  "code": "VALIDATION_FAILED",
  "errors": {
    "email": ["The email field must be a valid email address."]
  },
  "request_id": "01J..."
}
```

Use consistent codes such as:

- `AUTHENTICATION_REQUIRED`
- `INVALID_CREDENTIALS`
- `FORBIDDEN`
- `RESOURCE_NOT_FOUND`
- `VALIDATION_FAILED`
- `UPLOAD_TOO_LARGE`
- `UNSUPPORTED_FILE_TYPE`
- `CHECKSUM_MISMATCH`
- `BACKUP_SESSION_CLOSED`
- `AI_NOT_CONSENTED`
- `AI_INDEXING_FAILED`
- `RATE_LIMITED`

## 11. Complete prototype endpoint contract

All endpoints except those marked **Public** require `auth:sanctum`.

### 11.1 System

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `GET` | `/api/v1/health` | Liveness and API version; **Public** | `200` |
| `GET` | `/api/v1/capabilities` | Supported MIME types, upload limits, AI limit, feature flags | `200` |

The public health response must not reveal secrets, database credentials, file
paths, or exception details.

### 11.2 Authentication and account

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `POST` | `/api/v1/auth/register` | Create account and issue device token; **Public** | `201` |
| `POST` | `/api/v1/auth/login` | Validate credentials and issue device token; **Public** | `200` |
| `POST` | `/api/v1/auth/forgot-password` | Send reset link/code without revealing account existence; **Public** | `202` |
| `POST` | `/api/v1/auth/reset-password` | Reset password using token/code; **Public** | `200` |
| `POST` | `/api/v1/auth/email/verification-notification` | Resend verification message | `202` |
| `POST` | `/api/v1/auth/logout` | Revoke current token | `204` |
| `POST` | `/api/v1/auth/logout-all` | Revoke all user tokens | `204` |
| `GET` | `/api/v1/me` | Current account and preferences | `200` |
| `PATCH` | `/api/v1/me` | Update name and allowed preferences | `200` |
| `PATCH` | `/api/v1/me/password` | Change password after confirming current password | `204` |
| `DELETE` | `/api/v1/me` | Queue account/file deletion after confirmation | `202` |
| `GET` | `/api/v1/me/devices` | List active Sanctum device tokens without token values | `200` |
| `DELETE` | `/api/v1/me/devices/{tokenId}` | Revoke a selected device token | `204` |

Registration request:

```json
{
  "name": "Alex Johnson",
  "email": "alex@example.com",
  "password": "a-strong-password",
  "password_confirmation": "a-strong-password",
  "device_name": "Alex's Android phone",
  "ai_indexing_consent": true
}
```

Login/registration response:

```json
{
  "data": {
    "user": {
      "id": "01J...",
      "name": "Alex Johnson",
      "email": "alex@example.com",
      "ai_indexing_consent": true
    },
    "token": "plain-text-token-returned-once",
    "token_type": "Bearer"
  }
}
```

Rate-limit registration, login, forgot-password, and reset-password separately.

### 11.3 Backup policy

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `GET` | `/api/v1/backup-policy` | Retrieve the user's effective policy | `200` |
| `PUT` | `/api/v1/backup-policy` | Create or replace policy | `200` |

Example policy:

```json
{
  "frequency": "realtime",
  "network": "wifi",
  "minimum_battery_percent": 30,
  "destination": "cloud",
  "maximum_file_bytes": 524288000,
  "included_types": ["document", "image", "video"],
  "excluded_paths": ["/Android/data/cache", "/.tmp"],
  "ai_indexing_enabled": true
}
```

Network and battery values are preferences communicated to the mobile client;
the API cannot inspect the phone's current network or battery state.

### 11.4 Backup sessions

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `POST` | `/api/v1/backup-sessions` | Open an idempotent session | `201` |
| `GET` | `/api/v1/backup-sessions` | Paginated history with status filters | `200` |
| `GET` | `/api/v1/backup-sessions/{session}` | Session totals, errors, and files | `200` |
| `POST` | `/api/v1/backup-sessions/{session}/complete` | Declare client upload complete and finalize totals | `202` |
| `POST` | `/api/v1/backup-sessions/{session}/cancel` | Cancel an open/processing session | `200` |
| `POST` | `/api/v1/backup-sessions/{session}/retry` | Retry eligible failed processing | `202` |

Create session:

```json
{
  "client_session_id": "device-generated-uuid",
  "started_at": "2026-06-30T12:00:00Z",
  "files_discovered": 12
}
```

### 11.5 File upload and version creation

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `POST` | `/api/v1/backup-sessions/{session}/files` | Multipart upload; creates a logical file or new immutable version | `202` |

Multipart fields:

- `file`: required binary.
- `client_file_id`: recommended stable device identifier.
- `client_upload_id`: required idempotency UUID.
- `relative_path`: required normalized display path.
- `source_modified_at`: optional ISO 8601 value.
- `sha256`: required client checksum; server recomputes it.
- `request_ai_indexing`: boolean, defaults to policy.

Upload response:

```json
{
  "data": {
    "file": {
      "id": "01JFILE...",
      "name": "Project_Report.pdf",
      "relative_path": "/Documents/Project_Report.pdf",
      "latest_version": 3
    },
    "version": {
      "id": "01JVERSION...",
      "version_number": 3,
      "size_bytes": 2516582,
      "sha256": "...",
      "ai_status": "queued"
    }
  },
  "meta": {
    "poll": "/api/v1/files/01JFILE.../index-status"
  }
}
```

If the same idempotency key or `client_upload_id` is repeated, return the
original result instead of creating another version.

### 11.6 File metadata CRUD and trash

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `GET` | `/api/v1/files` | Paginated files with search/filter/sort | `200` |
| `GET` | `/api/v1/files/{file}` | Metadata, current version, and AI status | `200` |
| `PATCH` | `/api/v1/files/{file}` | Rename or update normalized relative path | `200` |
| `DELETE` | `/api/v1/files/{file}` | Soft-delete into trash | `204` |
| `POST` | `/api/v1/files/{file}/restore` | Restore a trashed logical file | `200` |
| `DELETE` | `/api/v1/files/{file}/purge` | Permanently remove metadata, indexes, and stored versions | `202` |
| `GET` | `/api/v1/files/{file}/download` | Authorized stream/current-version temporary redirect | `200`/`302` |

Supported file-list filters:

- `filter[status]`: `protected`, `pending`, `failed`, `not_indexed`.
- `filter[category]`: document/image/video/audio/archive/other.
- `filter[trash]`: boolean.
- `filter[ai_status]`.
- `filter[modified_after]`.
- `filter[path_prefix]`.
- `query`: basic filename/path lexical filter, distinct from AI search.

### 11.7 File versions

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `GET` | `/api/v1/files/{file}/versions` | Paginated immutable version timeline | `200` |
| `GET` | `/api/v1/files/{file}/versions/{version}` | Version metadata and indexing information | `200` |
| `GET` | `/api/v1/files/{file}/versions/{version}/download` | Authorized version download | `200`/`302` |
| `POST` | `/api/v1/files/{file}/versions/{version}/restore` | Create a new current version copied from an older one | `201` |
| `DELETE` | `/api/v1/files/{file}/versions/{version}` | Permanently delete a non-current version | `202` |

Restoring version 2 must create version 4 rather than mutating or deleting
versions 2 and 3. This preserves the audit trail.

### 11.8 AI indexing

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `GET` | `/api/v1/files/{file}/index-status` | Latest version state, description, keywords, timestamps, and safe failure | `200` |
| `POST` | `/api/v1/files/{file}/reindex` | Retry/rebuild latest-version index | `202` |
| `DELETE` | `/api/v1/files/{file}/index` | Remove description, chunks, and vectors while preserving backup | `202` |

Reindexing checks current consent and eligibility again. It must not let the
client choose arbitrary provider models.

### 11.9 AI search

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `POST` | `/api/v1/ai/search` | Semantic/hybrid search over the user's latest indexed versions | `200` |
| `GET` | `/api/v1/ai/search-history` | Paginated recent searches | `200` |
| `DELETE` | `/api/v1/ai/search-history` | Clear all current-user history | `204` |
| `DELETE` | `/api/v1/ai/search-history/{search}` | Delete one current-user search | `204` |

Search request:

```json
{
  "query": "the report discussing the 2025 marketing budget",
  "limit": 20,
  "minimum_match_percentage": 35,
  "filters": {
    "categories": ["document"],
    "mime_types": ["application/pdf"],
    "path_prefix": "/Documents",
    "modified_after": "2026-01-01T00:00:00Z"
  }
}
```

Search response:

```json
{
  "data": {
    "query": "the report discussing the 2025 marketing budget",
    "results": [
      {
        "file": {
          "id": "01JFILE...",
          "name": "Project_Report.pdf",
          "relative_path": "/Documents/Project_Report.pdf",
          "mime_type": "application/pdf",
          "size_bytes": 2516582,
          "version": 3
        },
        "match_percentage": 91.4,
        "match_type": "hybrid",
        "description": "A project report containing the 2025 marketing budget...",
        "matched_snippet": "Marketing allocation for the 2025 campaign...",
        "matched_keywords": ["marketing", "budget", "2025"],
        "download_url": "/api/v1/files/01JFILE.../download"
      }
    ]
  },
  "meta": {
    "result_count": 1,
    "duration_ms": 284,
    "score_notice": "Match percentage is a relevance score, not a probability."
  }
}
```

Search rules:

- Always filter by authenticated `user_id` before ranking.
- Search only the latest version unless `include_old_versions=true` is
  explicitly introduced later.
- Exclude trashed files by default.
- Do not send every stored description back to the AI provider.
- Cache query embeddings briefly by normalized query and embedding model.
- Rate-limit search per user to control provider cost.
- Return generic safe errors when the AI provider is unavailable.

### 11.10 Dashboard, storage, and recommendations

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `GET` | `/api/v1/dashboard` | Protected/pending/failed counts, recent activity, health score | `200` |
| `GET` | `/api/v1/storage` | Bytes and file counts by category and destination | `200` |
| `GET` | `/api/v1/recommendations` | Rule-based prototype recommendations | `200` |

Recommendations should initially be deterministic rules, such as unindexed
documents, failed uploads, duplicates by checksum, or files not backed up. Do
not spend generative-AI tokens on rules that can be computed from database
state.

### 11.11 Notifications

| Method | Endpoint | Purpose | Result |
|---|---|---|---|
| `GET` | `/api/v1/notifications` | Paginated notifications; filter unread | `200` |
| `PATCH` | `/api/v1/notifications/{notification}` | Mark one read/unread | `200` |
| `POST` | `/api/v1/notifications/mark-all-read` | Mark all current-user notifications read | `204` |
| `DELETE` | `/api/v1/notifications/{notification}` | Delete one notification | `204` |

## 12. Upload and indexing workflow

### 12.1 Synchronous upload transaction

1. Authenticate and authorize the backup session.
2. Validate request metadata and server-detected MIME type.
3. Normalize `relative_path`; reject traversal such as `../`.
4. Stream to a temporary private location while computing SHA-256 and size.
5. Reject checksum mismatch.
6. Derive a server-controlled key such as:
   `backups/{user_public_id}/{file_public_id}/v{n}/{random_name}`.
7. In a database transaction, create/update the logical file, create its
   immutable version, and update session counters.
8. Move the temporary object to its final private key.
9. Determine AI eligibility.
10. Dispatch `IndexFileVersion` after commit when eligible.
11. Return `202 Accepted`.

If database persistence fails after storage succeeds, delete the orphaned
object. If moving the object fails, roll back the version record.

### 12.2 Asynchronous indexing job

`IndexFileVersion` should:

1. Lock the version or use overlap-prevention middleware.
2. Return early if an index already exists for the same content hash and model.
3. Re-check user ownership, consent, file existence, MIME type, and size.
4. Set status to `extracting`.
5. Extract text locally.
6. Normalize encoding and remove control characters.
7. Enforce maximum extracted characters/tokens.
8. Set status to `describing`.
9. Ask the description provider for strict structured output:
   `description`, `keywords`, and `language`.
10. Split useful content into bounded chunks.
11. Set status to `embedding`.
12. Embed the description and chunks in batches.
13. Upsert the content index and chunks in a transaction.
14. Set status to `indexed` and timestamp it.
15. Create a file-indexed notification.

On failure:

- Record a stable failure code and sanitized message.
- Mark the version `failed`.
- Retry transient provider/network failures with exponential backoff.
- Do not endlessly retry unsupported or empty files.
- Ensure partially created vectors/chunks cannot appear in search.

## 13. AI provider abstraction and configuration

No controller or Eloquent model should call a vendor SDK directly.

Suggested interfaces:

```php
interface DescriptionGenerator
{
    public function describe(ExtractedDocument $document): FileDescription;
}

interface EmbeddingProvider
{
    public function dimensions(): int;

    /** @return list<EmbeddingVector> */
    public function embed(array $texts): array;
}
```

Environment/config values:

```dotenv
AI_ENABLED=true
AI_PROVIDER=openai
AI_DESCRIPTION_MODEL=
AI_EMBEDDING_MODEL=
AI_EMBEDDING_DIMENSIONS=
AI_MAX_FILE_BYTES=10485760
AI_MAX_EXTRACTED_CHARACTERS=100000
AI_SEARCH_MIN_SCORE=0.35
AI_SEARCH_SEMANTIC_WEIGHT=0.85
AI_SEARCH_LEXICAL_WEIGHT=0.15
AI_PROVIDER_TIMEOUT_SECONDS=30
AI_PROVIDER_MAX_ATTEMPTS=3
```

Validate on application boot that the configured embedding dimension is
consistent across configuration and matches the stored vectors. Changing
embedding models or dimensions requires a controlled reindex, not a silent
environment change.

Use Laravel's HTTP client behind the provider interface unless a maintained SDK
provides a clear benefit. Tests should use a fake provider so CI never calls or
bills a real AI service.

## 14. Security requirements

- Sanctum bearer tokens stored hashed on the server.
- Strong password validation and login/reset rate limiting.
- Policies for backup sessions, files, versions, searches, notifications, and
  device tokens.
- Ownership conditions included in database queries, not checked only after
  loading a resource.
- Server MIME detection; never trust extension or client MIME alone.
- Configurable upload and request-body limits at PHP and reverse-proxy levels.
- Random server storage names and strict path normalization.
- Private storage only; no `storage:link` for backup content.
- Checksums for integrity and duplicate detection.
- API secrets only in environment/secret storage.
- CORS restricted to known clients where applicable.
- Request IDs and audit-friendly structured logs with sensitive-field
  redaction.
- Rate limits for login, upload, reindex, and AI search.
- Account deletion must delete tokens, vectors, metadata, and all stored
  versions.
- A file purge must be authorized and asynchronous, with retryable physical
  deletion.
- Production error responses must not expose stack traces or physical paths.
- Add malware scanning before treating uploads as safe in any public beta.

Biometric authentication remains a mobile-device responsibility. The backend
issues/revokes tokens; it should never receive fingerprint or Face ID data.

## 15. Implementation phases

Estimates assume one developer familiar with Laravel. They are planning ranges,
not deadlines.

### Phase 0 — Confirm product and infrastructure decisions (0.5–1 day)

Tasks:

- Confirm MySQL availability in local and deployment environments.
- Select the AI provider and models through configuration.
- Confirm the 10 MB AI indexing limit and normal backup upload limit.
- Confirm supported file formats.
- Confirm consent wording and server-readable encryption decision.
- Create backend implementation branch, suggested:
  `feature/prototype-backup-api`.

Exit criteria:

- Decisions are recorded.
- A sample corpus and 10–20 expected search queries exist for evaluation.

### Phase 1 — API foundation (1–2 days)

Tasks:

- Run `php artisan install:api` to install Sanctum and API routing.
- Add `/api/v1` route grouping.
- Configure the MySQL connection.
- Add shared JSON success/error handling and request IDs.
- Add API resources, form requests, enums, and service directories.
- Document a basic local setup (PHP, Composer, MySQL, `php artisan serve`); no
  Docker.
- Add CI for Pint and PHPUnit.

Exit criteria:

- Health/capabilities endpoints pass tests.
- Database migrations run from an empty database.
- Authentication middleware can protect a sample endpoint.

### Phase 2 — Authentication and account APIs (1–2 days)

Tasks:

- Implement registration/login with device names and Sanctum tokens.
- Implement current-token and all-token logout.
- Implement profile/password/device CRUD.
- Implement password-reset notification flow.
- Add consent fields and consent audit timestamp.
- Add rate limiters and policy tests.

Exit criteria:

- Every authentication/account endpoint in section 11.2 is tested.
- A token cannot read another user's account or devices.

### Phase 3 — Backup domain and migrations (1–2 days)

Tasks:

- Create models, factories, migrations, relationships, casts, enums, and
  policies for policies, sessions, files, and versions.
- Add UUID/ULID route binding.
- Implement backup-policy and backup-session endpoints.
- Test state transitions and idempotent session creation.

Exit criteria:

- Sessions can be opened, completed, cancelled, listed, and retried.
- Invalid state transitions return `409 Conflict`.

### Phase 4 — Private file CRUD and versioning (2–3 days)

Tasks:

- Build streamed multipart upload with validation and checksum verification.
- Add safe storage key generation.
- Implement logical file creation/update and immutable version creation.
- Implement file list/detail/update/trash/restore/purge/download.
- Implement version list/detail/download/restore/delete.
- Add storage fakes and end-to-end feature tests.

Exit criteria:

- Ownership isolation is proven by tests.
- Repeated uploads with the same idempotency key do not duplicate versions.
- Restoring an older version creates a new latest version.
- No response exposes physical storage paths.

### Phase 5 — Text extraction and AI indexing (2–4 days)

Tasks:

- Add extractors for plain text, PDF, DOCX, CSV, and JSON.
- Add eligibility and content-normalization services.
- Create embedding storage columns (JSON) for content indexes and chunks.
- Implement description and embedding provider interfaces.
- Implement queued indexing job, retries, failure codes, and notifications.
- Implement index status, reindex, and index deletion endpoints.
- Record provider/model metadata without logging content.

Exit criteria:

- Every supported fixture becomes indexed using a fake AI provider in tests.
- Unsupported, oversized, empty, and non-consented files are skipped with the
  correct status.
- Queue retries do not duplicate chunks or indexes.

### Phase 6 — Semantic/hybrid search (2–3 days)

Tasks:

- Implement normalized query validation and filters.
- Embed one search query, then perform owner-scoped candidate retrieval and
  application-side cosine ranking.
- Add filename/description/keyword lexical scoring.
- Merge chunk hits into one result per logical file.
- Calculate, document, and test match percentage.
- Add threshold, result limit, timeout, caching, rate limit, and history.
- Evaluate against the sample corpus and adjust weights.

Exit criteria:

- Search returns expected files above unrelated files for the evaluation set.
- Deleted or other-user files never appear.
- Results include percentage, description, safe snippet, and download endpoint.

### Phase 7 — Dashboard, storage, recommendations, and notifications (1–2 days)

Tasks:

- Build aggregate queries for the current mobile dashboard.
- Add storage breakdown and rule-based recommendations.
- Emit database notifications from backup/index lifecycle events.
- Implement notification endpoints.

Exit criteria:

- Aggregate values derive from real records, not hard-coded UI values.

### Phase 8 — Hardening and API handoff (2–3 days)

Tasks:

- Complete authorization and validation audit.
- Add rate-limit and provider-outage tests.
- Add account-deletion and orphan-storage cleanup jobs.
- Run static formatting and full test suite.
- Add OpenAPI 3.1 specification with examples and error responses.
- Export an API collection and local environment.
- Add setup/deployment/queue-worker documentation.
- Seed a demo account and sample files without real personal data.

Exit criteria:

- A fresh developer can run the API, worker, database, and test suite from the
  README.
- The complete acceptance scenario in section 18 passes.
- The API contract is frozen for initial Flutter integration.

### Estimated total

Approximately **12–20 focused development days** for a tested backend prototype,
depending mainly on file extraction edge cases, deployment setup, and AI search
evaluation.

## 16. Testing strategy

### 16.1 Unit tests

- Eligibility decisions.
- Path normalization and traversal rejection.
- State transitions.
- MIME/category mapping.
- Search score calculation and percentage clamping.
- AI structured-response validation.
- Chunking boundaries.
- Checksum and duplicate rules.

### 16.2 Feature tests

- Every endpoint's success, validation, authentication, and authorization path.
- User A cannot list/download/search/delete any resource owned by User B.
- Upload limit, MIME mismatch, checksum mismatch, and idempotency.
- Trash exclusion and restore.
- Version restore creates a new immutable version.
- Consent disabled/revoked.
- Search filters and thresholds.
- Rate limiting.

### 16.3 Integration tests

- Application-side cosine similarity ranking against known fixtures.
- Private local/object storage adapter.
- Queue job chain with fake description/embedding providers.
- Password reset mail/notification using Laravel fakes.

### 16.4 AI evaluation set

Maintain a non-sensitive fixture corpus with:

- Different documents sharing keywords but different meanings.
- Semantically similar documents using different vocabulary.
- Filename-only matches.
- Unrelated documents.
- Very short and empty content.
- Duplicate content with different filenames.

For each test query, record expected top results and a minimum acceptable rank.
Do not test exact floating-point scores from a live provider; test ordering and
threshold behavior using fixed fake vectors.

## 17. Operations and deployment

Minimum prototype services:

- PHP/Laravel API.
- Nginx or equivalent reverse proxy.
- MySQL 8.
- One queue worker.
- Scheduler process for cleanup/retries.
- Private persistent storage or an S3-compatible bucket.
- Mail service or Mailpit in development.

Required process commands:

```text
php artisan migrate --force
php artisan queue:work --queue=ai,default --tries=3
php artisan schedule:work
```

Operational checks:

- `/api/v1/health` for HTTP liveness.
- Queue failure count and oldest pending job.
- AI provider latency/error rate and token usage.
- Indexing duration and failure status distribution.
- Storage bytes and orphaned object count.
- Search latency, result count, and no-result rate.

Backups of the SmartBackup service itself must include both the MySQL database
and the private object store; backing up only one makes file metadata or binary
content unrecoverable.

## 18. End-to-end acceptance scenario

The backend is ready for Flutter integration only when an automated or scripted
scenario proves all of the following:

1. Register User A and User B.
2. User A creates a backup policy and backup session.
3. User A uploads a small PDF with a valid checksum.
4. The API returns `202` and an AI status of `queued`.
5. The worker moves it through processing to `indexed`.
6. The index status returns a meaningful description and keywords.
7. A natural-language query returns the PDF with a match percentage.
8. An unrelated query does not return it above the threshold.
9. User B cannot see, search, download, mutate, or infer the file.
10. User A uploads changed content as version 2.
11. Search uses version 2 as the current version.
12. Restoring version 1 creates version 3.
13. Trash removes the file from normal lists and AI results.
14. Restore returns it to lists and search.
15. Purge deletes vectors, metadata, and all private stored objects.
16. Logout revokes the current token.
17. All tests and formatting checks pass.

## 19. Definition of done for the backend deliverable

- All endpoint tables in section 11 are implemented or explicitly versioned out
  of the prototype before implementation begins.
- API requests use form-request validation and API resources.
- Policies protect every user-owned model.
- Migrations work on a fresh MySQL database.
- Queue processing is idempotent and retryable.
- AI provider calls are abstracted and faked in tests.
- The search score is documented as relevance, not probability.
- Physical server paths and private storage keys never appear in API responses.
- PHPUnit suite passes.
- Pint passes.
- OpenAPI specification matches implemented routes and schemas.
- README explains local setup, migrations, queue workers, AI configuration, and
  test commands.
- A demo collection completes the end-to-end acceptance scenario.

## 20. Recommended implementation order for frontend integration

After the backend definition of done:

1. Add secure token storage and auth API integration in Flutter.
2. Replace hard-coded file lists with `/files`.
3. Implement multipart upload and backup-session progress.
4. Poll or refresh file indexing status.
5. Replace simulated AI search with `/ai/search`.
6. Add real download/restore/version actions.
7. Replace dashboard/history/notifications mock data.
8. Add platform file permissions and background scheduling last, because those
   are mobile concerns rather than API blockers.

All future Flutter work should be committed to the already-pushed branch:
`feature/functional-smart-backup`.

## 21. Risks and mitigations

| Risk | Mitigation |
|---|---|
| AI search percentage is interpreted as certainty | Label it as relevance and calibrate thresholds |
| Provider cost grows with every backup | Size/type limits, deduplication by content hash, queues, batching, and rate limits |
| Sensitive content is sent externally | Explicit consent, provider abstraction, redacted logs, deletion endpoint, documented privacy |
| Long extraction blocks uploads | Always process asynchronously |
| Duplicate mobile retries create duplicate versions | Idempotency key, client upload ID, checksum rules |
| Server paths leak | Generated storage keys and authorized download endpoints only |
| Cross-user vector results leak data | Apply `user_id` and deletion filters when selecting candidates, before computing similarity |
| Embedding model changes invalidate vectors | Store model/dimensions and run controlled reindexing |
| Unsupported/scanned documents produce weak results | Explicit skip/failure states; add OCR only after core prototype |
| “End-to-end encryption” conflicts with server AI | Use honest prototype encryption language or move AI on-device later |

## 22. Primary technical references

- [Laravel 12 Sanctum and mobile authentication](https://laravel.com/docs/12.x/sanctum)
- [Laravel 12 authentication](https://laravel.com/docs/12.x/authentication)
- [Laravel 12 queues](https://laravel.com/docs/12.x/queues)
- [Laravel 12 filesystem](https://laravel.com/docs/12.x/filesystem)
- [Laravel 12 validation](https://laravel.com/docs/12.x/validation)
- [Laravel 12 rate limiting](https://laravel.com/docs/12.x/rate-limiting)
- [Laravel 12 API resources](https://laravel.com/docs/12.x/eloquent-resources)
- [Laravel 12 testing](https://laravel.com/docs/12.x/testing)
- [Laravel 12 database (MySQL)](https://laravel.com/docs/12.x/database)
- [OpenAI embeddings API reference](https://platform.openai.com/docs/api-reference/embeddings)
