---
phase: 07-file-storage
plan: 02
subsystem: file-storage
tags: [file-upload, signed-urls, observer, s3, cleanup]
dependency_graph:
  requires: ["07-01"]
  provides: ["file-upload-api", "signed-url-api", "user-file-cleanup"]
  affects: ["backend/routes/api.php", "backend/app/Providers/AppServiceProvider.php"]
tech_stack:
  added: []
  patterns: ["single-action-invokable-controller", "eloquent-observer", "laravel-storage-facade"]
key_files:
  created:
    - backend/app/Services/FileService.php
    - backend/app/Http/Requests/Api/V1/File/UploadFileRequest.php
    - backend/app/Http/Resources/Api/V1/FileResource.php
    - backend/app/Http/Controllers/Api/V1/File/UploadFileController.php
    - backend/app/Http/Controllers/Api/V1/File/SignedFileUrlController.php
    - backend/app/Observers/UserObserver.php
  modified:
    - backend/app/Providers/AppServiceProvider.php
    - backend/routes/api.php
decisions:
  - "FileService::upload() stores files at {user_id}/{uuid}.{ext} via config-driven disk"
  - "SignedFileUrlController enforces ownership check (403 if user_id mismatch)"
  - "UserObserver::deleting() cleans up S3 files before DB record deletion"
  - "FileResource::withSignedUrl() fluent method attaches signed URL at controller layer"
metrics:
  duration: "~10 minutes"
  completed: "2026-04-03"
  tasks_completed: 2
  files_created: 6
  files_modified: 2
---

# Phase 07 Plan 02: File Upload API Summary

**One-liner:** File upload API with signed URL generation and automatic S3 cleanup on user account deletion via Eloquent observer.

## What Was Built

### Task 1: FileService + UploadFileRequest + FileResource

- **FileService** (`backend/app/Services/FileService.php`): Core service with three methods:
  - `upload()` — stores file on config-driven S3 disk at `{user_id}/{uuid}.{ext}`, creates File DB record
  - `signedUrl()` — generates temporary URL expiring after `SIGNED_URL_EXPIRY_MINUTES` (default 60)
  - `deleteAllForUser()` — iterates user's files, deletes each from S3 then bulk-deletes DB records
- **UploadFileRequest** (`backend/app/Http/Requests/Api/V1/File/UploadFileRequest.php`): Validates file with `max` (from `MAX_UPLOAD_SIZE_MB * 1024 KB`) and `mimetypes` (from `config('storage.allowed_mimes')`) rules
- **FileResource** (`backend/app/Http/Resources/Api/V1/FileResource.php`): Returns `{id, filename, mime_type, size, signed_url, created_at}`; `withSignedUrl()` fluent method attaches URL before response

### Task 2: Controllers + Routes + UserObserver

- **UploadFileController** (`backend/app/Http/Controllers/Api/V1/File/UploadFileController.php`): Invokable; accepts `UploadFileRequest`, calls `FileService::upload()` then `FileService::signedUrl()`, returns `FileResource` with 201 status
- **SignedFileUrlController** (`backend/app/Http/Controllers/Api/V1/File/SignedFileUrlController.php`): Invokable; checks `file->user_id === request->user()->id` (403 if not owner), returns fresh signed URL with expiry
- **UserObserver** (`backend/app/Observers/UserObserver.php`): Handles `deleting` event, calls `FileService::deleteAllForUser()` before user record is removed
- **AppServiceProvider**: Observer registered via `User::observe(UserObserver::class)` in `boot()`
- **routes/api.php**: Two routes inside `auth:sanctum` group — `POST files` and `GET files/{file}/url`

## Commits

| Task | Commit | Files |
|------|--------|-------|
| 1 | `4b3a6e8` | FileService.php, UploadFileRequest.php, FileResource.php |
| 2 | `46747a5` | UploadFileController.php, SignedFileUrlController.php, UserObserver.php, AppServiceProvider.php, routes/api.php |

## Deviations from Plan

None — plan executed exactly as written.

## Known Stubs

None — all endpoints are fully wired with real logic.

## Self-Check: PASSED

- `backend/app/Services/FileService.php` — FOUND
- `backend/app/Http/Requests/Api/V1/File/UploadFileRequest.php` — FOUND
- `backend/app/Http/Resources/Api/V1/FileResource.php` — FOUND
- `backend/app/Http/Controllers/Api/V1/File/UploadFileController.php` — FOUND
- `backend/app/Http/Controllers/Api/V1/File/SignedFileUrlController.php` — FOUND
- `backend/app/Observers/UserObserver.php` — FOUND
- Commits `4b3a6e8` and `46747a5` — FOUND
