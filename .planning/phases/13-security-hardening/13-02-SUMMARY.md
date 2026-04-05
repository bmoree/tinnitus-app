---
phase: 13-security-hardening
plan: 02
subsystem: backend/filament
tags: [security, filament, impersonation, admin-panel]
dependency_graph:
  requires: []
  provides: [impersonation-guards, bulk-delete-guard, edit-delete-guard, widget-cleanup]
  affects: [backend/app/Models/User.php, backend/app/Filament/Resources/UserResource.php, backend/app/Filament/Resources/UserResource/Pages/EditUser.php, backend/app/Providers/Filament/AdminPanelProvider.php]
tech_stack:
  added: []
  patterns: [model-level-impersonation-guard, superadmin-safe-bulk-actions]
key_files:
  created: []
  modified:
    - backend/app/Models/User.php
    - backend/app/Filament/Resources/UserResource.php
    - backend/app/Filament/Resources/UserResource/Pages/EditUser.php
    - backend/app/Providers/Filament/AdminPanelProvider.php
decisions:
  - canImpersonate/canBeImpersonated enforced at model level to prevent bypass via crafted requests
  - Bulk delete uses reject() to silently skip superadmin records rather than throwing an error
  - EditUser delete action hidden via visible() callback to prevent accidental superadmin deletion
  - FilamentInfoWidget removed to avoid leaking framework version info in admin dashboard
metrics:
  duration: 5m
  completed: 2026-04-04
  tasks_completed: 2
  files_modified: 4
---

# Phase 13 Plan 02: Filament Admin Panel Hardening Summary

Superadmin-safe impersonation guards, bulk delete/edit protection, is_superadmin toggle removal, and FilamentInfoWidget cleanup for findings 1.3, 1.11, H-26, H-27, H-28.

## What Was Built

Four security fixes to the Filament admin panel:

1. **Impersonation guards** — `canImpersonate()` and `canBeImpersonated()` methods added to `User.php`. Only superadmins can initiate impersonation; superadmin accounts cannot be impersonated. Enforced at model level by the Lab404\Impersonate trait.

2. **Bulk delete guard** — `DeleteBulkAction` now uses a custom `action()` callback that calls `reject(fn ($record) => $record->is_superadmin)->each->delete()`, silently skipping superadmin records.

3. **Edit-page delete guard** — `DeleteAction` on `EditUser` page wrapped with `->visible(fn (): bool => ! $this->record->is_superadmin)` so the delete button is hidden when viewing a superadmin record.

4. **is_superadmin toggle removed** — `Toggle::make('is_superadmin')` removed from the form schema. Superadmin status cannot be changed via the UI (not in `$fillable` either).

5. **FilamentInfoWidget removed** — Widget array in `AdminPanelProvider` reduced to `AccountWidget` only, removing the framework version widget.

## Tasks Completed

| Task | Name | Commit | Files |
|------|------|--------|-------|
| 1 | Impersonation guards on User model | 5d51865 | backend/app/Models/User.php |
| 2 | Filament bulk delete guard, edit-page delete guard, toggle removal, widget cleanup | 496d623 | UserResource.php, EditUser.php, AdminPanelProvider.php |

## Deviations from Plan

None - plan executed exactly as written.

## Self-Check: PASSED
