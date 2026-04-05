# Phase 7: File Storage - Context

**Gathered:** 2026-04-03
**Status:** Ready for planning

<domain>
## Phase Boundary

Files can be uploaded via API to DigitalOcean Spaces, served via signed CDN URLs, and automatically cleaned up when a user deletes their account. Dev environment includes MinIO for local S3-compatible storage.

</domain>

<decisions>
## Implementation Decisions

### Storage Architecture
- MinIO container in compose.yaml for local S3-compatible dev storage
- File paths organized as `{user_id}/{uuid}.{ext}` — simple, no collisions, easy per-user cleanup
- `DO_SPACES_CDN_ENDPOINT` env var in `filesystems.php` config for zero-code CDN endpoint switching
- Signed URL expiry: 60 minutes default, configurable via `SIGNED_URL_EXPIRY_MINUTES` env var

### Upload API Design
- `POST /api/v1/files` with multipart form data — matches existing API versioning pattern
- 50MB default file size limit via `MAX_UPLOAD_SIZE_MB` env var
- Whitelist MIME types in `config/storage.php`: images (jpg/png/gif/webp/svg), PDFs, common docs
- Response returns `{id, filename, mime_type, size, signed_url}` — everything client needs in one response

### Cleanup & Data Model
- `files` table: `user_id`, `disk`, `path`, `filename`, `mime_type`, `size`, `metadata` (JSON)
- User `deleting` model observer — iterates user files, deletes from S3, then DB rows
- No orphan file cleanup — products add their own retention policies

### Claude's Discretion
- Form request validation class design
- File service class structure
- MinIO bucket auto-creation in setup scripts
- .env.example variable documentation

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- `User` model with `deleting` event support
- `DeleteAccountController` already handles account deletion — observer will hook into model lifecycle
- `compose.yaml` with existing service definitions (postgres, redis, meilisearch, mailpit)
- `docker/scripts/setup.sh` and `cleanup.sh` for service initialization

### Established Patterns
- Single-action invokable controllers under `Api\V1\` namespace
- Auth via Sanctum middleware (`auth:sanctum`)
- Config files in `backend/config/`
- Environment variables in `backend/.env.example`

### Integration Points
- `compose.yaml` — add MinIO service
- `backend/config/filesystems.php` — add DO Spaces disk config
- `backend/routes/api.php` — add file upload/download routes
- `backend/.env.example` — add storage env vars
- `docker/scripts/setup.sh` — MinIO bucket initialization

</code_context>

<specifics>
## Specific Ideas

No specific requirements — open to standard Laravel Storage facade approaches.

</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within phase scope.

</deferred>
