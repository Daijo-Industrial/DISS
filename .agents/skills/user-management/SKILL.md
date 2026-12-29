---
name: user-management
description: Domain knowledge, user repository architecture, page visit telemetry, dormant user tracking (>30d), and tabbed admin edit conventions in DISS.
---

# User Management & Activity Telemetry

## 1. Domain & Persistence Architecture

- **`User` Entity** (`App\Domain\User\Entities\User`): Immutability helpers (`emailVerifiedAt`, `lastVisitedAt`, `createdAt`).
- **`UserRepository`** (`App\Domain\User\Repositories\UserRepository`): Interface for pagination with `onlyDormant`, and `countDormantUsers(int $days = 30)`.
- **`EloquentUserRepository`** (`App\Infrastructure\Persistence\Eloquent\Repositories\EloquentUserRepository`): Subquery optimization:
  `(SELECT MAX(last_visited_at) FROM user_page_visits WHERE user_page_visits.user_id = users.id) as last_visited_at`
- **DTO**: `App\Application\User\DTOs\UserWithEmployeeSummary`.

## 2. Activity Telemetry & Dormancy Rules

- **Table**: `user_page_visits` (`user_id`, `route_name`, `visit_count`, `last_visited_at`).
- **Middleware**: `TrackPageVisits` records page hits and timestamps on named routes.
- **Dormancy Condition**:
  An account is dormant if `is_active = true` AND:
  - `last_visited_at < now() - 30 days`, OR
  - `last_visited_at IS NULL` AND `created_at < now() - 30 days`.
- **UI Indicators**: Relative timestamps (`• Active <diffForHumans>` vs `• Dormant`) and filter chip `[⚠️ X Dormant (>30d)]`.

## 3. User Edit Layout & Tabs

- **Layout**: Extends `new.layouts.app` wrapped in `max-w-6xl mx-auto`.
- **Header**: Initial avatar, Name, Email, Status badges, and `← Back to Users`.
- **4-Tab Interface** (`#[Url(history: true)] public string $tab = 'profile'`):
  1. `profile`: Identity, Employee linkage search, Active toggle switch.
  2. `roles`: Module-grouped role chips, legacy direct permissions notice.
  3. `activity`: Telemetry metrics (Last Active, Total Hits, Distinct Routes), Top 10 routes.
  4. `security`: Password reset, direct email verification override.

## 4. Super-Admin Enforcement (`users.is_super_admin`)

The Spatie `super-admin` role has been **removed** and replaced by a dedicated indexed boolean column `users.is_super_admin` (`2026_12_29_132000_add_is_super_admin_to_users_table.php`).
- **Model Helpers**: `$user->isSuperAdmin(): bool` and `User::superAdmins()` query scope.
- **Factory State**: `User::factory()->superAdmin()->create()`.
- **Global Gate**: `Gate::before` checks `$user->isSuperAdmin()`.
- **Middleware & Blade**: `super_admin` (`EnsureUserIsSuperAdmin`) route middleware and `@superadmin` Blade directive.
- **Legacy Note**: `PermissionSyncManager` was removed in PR #141; manage permissions via `PermissionRegistry` and role screens.

## 5. Timestamp & Timezone Preferences

- **Schema**: `users.preferences` JSON column (`2026_12_29_000001_add_preferences_to_users_table.php`) storing `date_format`, `time_format`, and `timezone`.
- **Formatter**: `App\Support\TimestampFormatter` (defaults: `Y-m-d`, `H:i:s`, `Asia/Jakarta`).
- **Blade Directives**: `@userDate($expr)`, `@userTime($expr)`, `@userDatetime($expr)`. `@formatDate($expr)` now delegates to `TimestampFormatter::date()`.

## 6. Unified Spatie Activity & Security Audit Logging

- **Single Table**: Legacy `activity_logs` table and `App\Models\ActivityLog` were dropped (`2026_12_29_000000_drop_legacy_activity_logs_table.php`). All audit logs live in Spatie `activity_log`.
- **UUID Subject Support**: `activity_log.subject_id` is `string(36)` nullable (`2026_12_29_153000_change_subject_id_to_string_in_activity_log_table.php`) so UUID-keyed models (e.g., `Vehicle`) log cleanly.
- **Auth Security Listener**: `App\Listeners\LogAuthActivity` logs `login`, `logout`, `login_failed`, and `password_reset` under log name `security`.
- **Model Coverage**: `LogsActivity` enabled on `User`, `UserSignature`, `Department`, `Employee`, `RuleTemplate`, `RuleStepTemplate`, `Vehicle`, `VehicleDocument`, `VehicleInspection`, `AttendanceRecord`, `AssetMaintenanceReport`, `EmployeeTraining`, `EmployeeWarningLog`, and `ImportantDoc`.
- **Pruning**: `DeleteOldActivityLogs` deletes solely from Spatie `activity_log`.

## 7. Runbooks

```bash
# Run user administration, super-admin, and audit log tests
docker exec diss-laravel.test-1 php artisan test --filter="UserIndexTest|SuperAdminColumnTest|AuditLogPageTest"
```
