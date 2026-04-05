---
phase: 08-async-ai-jobs
plan: "01"
subsystem: backend
tags: [generations, async, events, horizon, broadcasting, eloquent]
dependency_graph:
  requires: [07-file-storage]
  provides: [generation-model, generation-events, generation-factory, generations-queue]
  affects: [08-02-generation-job-and-api, 09-reverb-websockets]
tech_stack:
  added: []
  patterns:
    - GenerationStatus backed enum with label() method
    - HasUuids + HasFactory on Generation model
    - Lifecycle methods (markAsProcessing, markAsCompleted, markAsFailed) dispatch broadcast events inline
    - foreignUuid for result_file_id FK to uuid-keyed files table
key_files:
  created:
    - backend/app/Enums/GenerationStatus.php
    - backend/app/Models/Generation.php (replaced placeholder)
    - backend/database/factories/GenerationFactory.php
    - backend/app/Http/Resources/Api/V1/GenerationResource.php
    - backend/app/Events/GenerationStarted.php
    - backend/app/Events/GenerationCompleted.php
    - backend/app/Events/GenerationFailed.php
    - backend/database/migrations/2026_04_03_115913_create_generations_table.php
  modified:
    - backend/config/horizon.php
decisions:
  - foreignUuid used for result_file_id (not foreignId) because files table has UUID primary key
  - Events created alongside model in Task 1 to resolve circular import (model imports events)
metrics:
  duration: "~20 minutes"
  completed: "2026-04-03"
  tasks: 2
  files: 9
---

# Phase 08 Plan 01: Generations Foundation Summary

**One-liner:** Generations table with UUID PK, GenerationStatus enum, lifecycle model methods dispatching ShouldBroadcast events on a private user channel, factory with 4 states, and Horizon supervisor-generations queue in both environments.

## Tasks Completed

| Task | Name | Commit | Files |
|------|------|--------|-------|
| 1 | Generations migration, model, factory, enum, resource | e3d411b | GenerationStatus.php, Generation.php, GenerationFactory.php, GenerationResource.php, migration, 3 events |
| 2 | Horizon generations queue supervisor | 7b7757b | horizon.php |

## Deviations from Plan

### Auto-fixed Issues

**1. [Rule 1 - Bug] Fixed foreignId → foreignUuid for result_file_id**
- **Found during:** Task 1 (migration run)
- **Issue:** `foreignId()` creates a bigint column; `files.id` is a UUID. PostgreSQL rejected the foreign key constraint with a datatype mismatch error.
- **Fix:** Changed `$table->foreignId('result_file_id')` to `$table->foreignUuid('result_file_id')` in the migration.
- **Files modified:** backend/database/migrations/2026_04_03_115913_create_generations_table.php
- **Commit:** e3d411b

**2. [Rule 3 - Blocking] Created events in Task 1 (not Task 2)**
- **Found during:** Task 1
- **Issue:** Generation model imports GenerationStarted, GenerationCompleted, GenerationFailed events in its lifecycle methods. Creating the model without the events would cause autoload errors.
- **Fix:** Events directory created and all three events written before running the migration.
- **Files modified:** backend/app/Events/*.php
- **Commit:** e3d411b

## Verification Results

- generations table migrated: `[2] Ran` (confirmed via migrate:status)
- Generation model loads: `getTable()` returns `generations`
- Factory works: `Generation::factory()->make()->type` returns `test_generation`
- Events load: `class_exists()` returns `1,1,1` for all three
- Horizon config: `supervisor-generations` present in both production and local environments

## Known Stubs

None.

## Self-Check: PASSED
