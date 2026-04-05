---
phase: 08-async-ai-jobs
plan: 02
subsystem: backend/async-ai-jobs
tags: [jobs, queue, generation, file-storage, api]
dependency_graph:
  requires: [08-01]
  provides: [generation-job-base, generation-status-api]
  affects: [backend/routes/api.php, backend/app/Jobs, backend/app/Http/Controllers/Api/V1/Generation]
tech_stack:
  added: []
  patterns: [abstract-job-lifecycle, route-model-binding-ownership, storage-facade-raw-write]
key_files:
  created:
    - backend/app/Jobs/GenerationJob.php
    - backend/app/Jobs/ExampleGenerationJob.php
    - backend/app/Http/Controllers/Api/V1/Generation/ShowGenerationController.php
  modified:
    - backend/routes/api.php
decisions:
  - GenerationJob uses Storage facade directly (not FileService) because FileService expects UploadedFile; jobs receive raw string content from AI APIs
  - ExampleGenerationJob sleeps 2s to simulate AI latency and returns JSON for pipeline testing
  - failed() hook marks generation as failed defensively — handles edge case where handle() throws before markAsFailed is called
metrics:
  duration: ~3 minutes
  completed_date: "2026-04-03"
  tasks: 2
  files: 4
---

# Phase 08 Plan 02: Async AI Job Pipeline — GenerationJob and Status API Summary

Abstract GenerationJob base class with retry logic, DO Spaces result storage, and lifecycle events, plus GET /api/v1/generations/{id} with Sanctum auth and user ownership enforcement.

## Tasks Completed

| # | Task | Commit | Files |
|---|------|--------|-------|
| 1 | Abstract GenerationJob and ExampleGenerationJob | 904b45d | backend/app/Jobs/GenerationJob.php, backend/app/Jobs/ExampleGenerationJob.php |
| 2 | Generation status API endpoint with ownership enforcement | 769a1ad | backend/app/Http/Controllers/Api/V1/Generation/ShowGenerationController.php, backend/routes/api.php |

## What Was Built

**Task 1: GenerationJob abstract base class**

- `abstract class GenerationJob implements ShouldQueue` with `tries=3`, `backoff=[10,30,60]`, `timeout=120`, dispatched to `generations` Horizon queue
- `handle(FileService $fileService)` runs the full lifecycle: load generation → `markAsProcessing()` → `execute()` (abstract) → store result to DO Spaces via `Storage::disk()` → create `File` record → `markAsCompleted($signedUrl, $file)` or `markAsFailed($error)` on max retries
- `failed()` hook provides a safety net — marks generation failed and logs error even if handle() throws before setting status
- `ExampleGenerationJob` extends base, sleeps 2s, returns JSON result — concrete example products replace with real AI logic

**Task 2: ShowGenerationController and route**

- Single-action invokable controller at `App\Http\Controllers\Api\V1\Generation\ShowGenerationController`
- Route model binding resolves `Generation` by UUID; ownership check returns 403 if `generation->user_id !== $request->user()->id`
- Returns `GenerationResource` JSON for authenticated owner
- Route added inside `auth:sanctum` middleware group: `GET /api/v1/generations/{generation}`

## Decisions Made

- **Raw Storage facade in jobs** — `FileService::upload()` accepts `UploadedFile` (HTTP context); jobs receive raw string content from AI APIs. Using `Storage::disk()->put()` directly is the correct pattern here.
- **`failed()` as safety net** — even if the job is retried and ultimately exhausted by Laravel's worker before reaching max attempts check, `failed()` guarantees the DB record is marked. Belt-and-suspenders approach.

## Deviations from Plan

None — plan executed exactly as written.

## Known Stubs

None — GenerationJob is fully wired; ExampleGenerationJob is an intentional placeholder (documented) that products replace with their AI logic.

## Self-Check: PASSED

- backend/app/Jobs/GenerationJob.php — FOUND
- backend/app/Jobs/ExampleGenerationJob.php — FOUND
- backend/app/Http/Controllers/Api/V1/Generation/ShowGenerationController.php — FOUND
- Commit 904b45d — FOUND
- Commit 769a1ad — FOUND
