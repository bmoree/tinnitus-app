---
plan: 18-01
status: complete
started: 2026-04-04
completed: 2026-04-04
---

## Summary

Created backend foundation for app config and ToS registration. Added `app_settings` table with single-row pattern, public `GET /api/v1/config` endpoint returning paid_mode/support_email/tos_url/privacy_url/tos_version, Filament AppSettingResource for superadmin management, and ToS acceptance columns on users table. Registration now requires `tos_accepted` and `tos_version`, storing `accepted_tos_at` timestamp.

## Key Files

### Created
- `backend/database/migrations/2026_04_04_173910_create_app_settings_table.php`
- `backend/database/migrations/2026_04_04_174207_add_tos_columns_to_users_table.php`
- `backend/app/Models/AppSetting.php`
- `backend/database/factories/AppSettingFactory.php`
- `backend/database/seeders/AppSettingSeeder.php`
- `backend/app/Http/Controllers/Api/V1/AppConfigController.php`
- `backend/app/Filament/Resources/AppSettingResource.php`
- `backend/tests/Feature/Api/V1/AppConfigTest.php`

### Modified
- `backend/routes/api.php` — added public config route
- `backend/app/Models/User.php` — added ToS fillable/casts
- `backend/app/Http/Requests/Auth/RegisterRequest.php` — added ToS validation rules
- `backend/app/Http/Controllers/Api/V1/Auth/RegisterController.php` — stores ToS acceptance
- `backend/tests/Feature/Auth/RegisterTest.php` — added ToS test cases
- `backend/database/seeders/DatabaseSeeder.php` — calls AppSettingSeeder

## Verification
- 4 AppConfig tests pass
- 10 Register tests pass (3 new ToS tests)

## Decisions
- AppSetting uses single-row pattern with `::current()` static helper
- AppSettingSeeder runs in all environments (not just local/testing)
- Filament resource disables create/delete (single-row)
