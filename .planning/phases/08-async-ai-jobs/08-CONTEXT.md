# Phase 8: Async AI Jobs - Context

**Gathered:** 2026-04-03
**Status:** Ready for planning

<domain>
## Phase Boundary

The generations table and GenerationJob base class are in place, broadcast events fire on job state changes, and the status endpoint enforces ownership. This is the async job pipeline foundation — products extend GenerationJob with their own AI logic.

</domain>

<decisions>
## Implementation Decisions

### Claude's Discretion
All implementation choices are at Claude's discretion — infrastructure phase. Use ROADMAP phase goal, success criteria, and codebase conventions to guide decisions.

Key technical requirements from success criteria:
- `generations` table with status lifecycle: pending → processing → completed/failed
- `GenerationJob` abstract base class dispatched to Horizon queue
- Successful jobs store results to DO Spaces (Phase 7 FileService)
- 3 retry attempts before marking failed
- Broadcast events: GenerationStarted, GenerationCompleted, GenerationFailed (via Reverb channels)
- GET /api/v1/generations/{id} with ownership enforcement (403 for other users' generations)
- Note: Phase 6 created a placeholder Generation model — replace/extend it with the real implementation

</decisions>

<code_context>
## Existing Code Insights

### Reusable Assets
- `FileService` from Phase 7 — store generation results to DO Spaces
- `File` model — generation results link to files
- Horizon already configured with supervisor queues
- `Generation` placeholder model from Phase 6 (Filament admin)
- `GenerationsRelationManager` in Filament — will auto-populate once real model exists

### Established Patterns
- Single-action invokable controllers under `Api\V1\`
- Auth via `auth:sanctum` middleware
- Broadcast events will use Reverb (configured in Phase 9)

### Integration Points
- `backend/app/Models/Generation.php` — replace placeholder with real model
- `backend/routes/api.php` — add generations status route
- `backend/config/horizon.php` — add generations queue supervisor
- Phase 9 will configure Reverb to actually broadcast these events

</code_context>

<specifics>
## Specific Ideas

No specific requirements — infrastructure phase.

</specifics>

<deferred>
## Deferred Ideas

None.

</deferred>
