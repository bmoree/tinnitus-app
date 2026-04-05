---
phase: 07-file-storage
plan: "01"
subsystem: storage
tags: [minio, s3, do-spaces, filesystem, file-model, migration]
dependency_graph:
  requires: []
  provides: [File model, files migration, do-spaces disk config, storage validation config, MinIO dev service]
  affects: [backend/config/filesystems.php, backend/config/storage.php, compose.yaml]
tech_stack:
  added: []
  patterns: [S3-compatible storage with MinIO for local dev, UUID primary key on File model, MIME whitelist in config]
key_files:
  created:
    - backend/app/Models/File.php
    - backend/database/factories/FileFactory.php
    - backend/database/migrations/2026_04_03_114443_create_files_table.php
    - backend/config/storage.php
  modified:
    - compose.yaml
    - docker/scripts/setup.sh
    - backend/.env.example
    - backend/config/filesystems.php
    - backend/app/Models/User.php
decisions:
  - MinIO added as local dev equivalent of DigitalOcean Spaces using path-style endpoints (AWS_USE_PATH_STYLE_ENDPOINT=true)
  - do-spaces disk has throw=true so upload failures surface as exceptions rather than silently failing
  - DO_SPACES_CDN_ENDPOINT env var allows CDN URL switching without code changes (empty = use bucket URL directly)
  - File model uses HasUuids for privacy-safe IDs that don't expose upload counts
metrics:
  duration: "~4 minutes"
  completed: "2026-04-03T11:46:24Z"
  tasks_completed: 2
  files_changed: 9
---

# Phase 07 Plan 01: MinIO Dev Storage + File Foundation Summary

MinIO S3-compatible dev container, do-spaces filesystem disk, upload validation config, and File model/migration/factory ready for the upload API.

## Tasks Completed

| # | Task | Commit | Status |
|---|------|--------|--------|
| 1 | MinIO container + setup script + env vars | 72c89d7 | Complete |
| 2 | Filesystem config + storage config + File model/migration/factory | 97fcd82 | Complete |

## What Was Built

**MinIO dev storage (Task 1)**
- `compose.yaml`: Added `minio` service (ports 9000/9001) with persistent `saas-minio` volume and health check
- `docker/scripts/setup.sh`: Added Step 12 to create the default bucket (`saas-uploads`) after MinIO starts; updated access list to include MinIO Console URL
- `backend/.env.example`: Replaced generic AWS section with storage-specific vars — `AWS_ENDPOINT=http://minio:9000`, `AWS_BUCKET=saas-uploads`, `AWS_USE_PATH_STYLE_ENDPOINT=true`, `DO_SPACES_CDN_ENDPOINT=`, `MAX_UPLOAD_SIZE_MB=50`, `SIGNED_URL_EXPIRY_MINUTES=60`

**Storage infrastructure (Task 2)**
- `backend/config/filesystems.php`: Added `do-spaces` disk alongside existing `s3` — uses `DO_SPACES_CDN_ENDPOINT` as `url` for CDN switching, `throw => true` for explicit error handling
- `backend/config/storage.php`: New config with `allowed_mimes` whitelist (12 types: images, PDF, Office docs, CSV/text), `max_upload_size_mb`, `signed_url_expiry_minutes`, and `disk` key
- `backend/database/migrations/2026_04_03_114443_create_files_table.php`: Files table with UUID primary key, `user_id` FK with cascade delete, `disk`, `path`, `filename`, `mime_type`, `size`, `metadata` (JSON nullable), timestamps, index on `user_id`
- `backend/app/Models/File.php`: Eloquent model with `HasUuids`, `HasFactory`, `user()` BelongsTo, and `metadata`/`size` casts
- `backend/database/factories/FileFactory.php`: Factory generating realistic files (JPEG/PNG/PDF) with correct extensions and random sizes
- `backend/app/Models/User.php`: Added `files()` HasMany relationship

## Deviations from Plan

None — plan executed exactly as written.

## Known Stubs

None — all config values resolve to real env vars; no hardcoded placeholders flow to rendering.

## Self-Check: PASSED

All created files confirmed on disk. Both task commits verified in git log.
