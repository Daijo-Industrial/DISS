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
- **Optional Employee / NIK Linkage**: `users` has no `nik` column; `employee_id` is a **nullable** FK to `employees.id` (`nullOnDelete`). `UserRequest` rules mark `employeeId` as `nullable` (do not add `employeeId.required` messages). Only employee-scoped flows (e.g., `SupportBubble` ticketing) require a linked employee.

## 2. Activity Telemetry & Dormancy Rules

- **Table**: `user_page_visits` (`user_id`, `route_name`, `visit_count`, `last_visited_at`).
- **Middleware**: `TrackPageVisits` records page hits and timestamps on named routes.
- **Dormancy Condition**:
  An account is dormant if `is_active = true` AND:
  - `last_visited_at < now() - 30 days`, OR
  - `last_visited_at IS NULL` AND `created_at < now() - 30 days`.
- **UI Indicators**: Relative timestamps (`• Active <diffForHumans>` vs `• Dormant`) and filter chip `[⚠️ X Dormant (>30d)]`.

## 3. User Create & Edit UI Conventions

- **Layout**: Extends `new.layouts.app` wrapped in `max-w-6xl mx-auto`.
- **Console Design System**: Always use `<x-console.page-header>`, `<x-console.card>`, and `<x-console.status-badge>` with flat `rounded-lg` cards, `rounded-md` inner controls, `border-slate-200`, `h-8 text-xs`, `indigo-600` primary/focus accents (`focus:ring-indigo-500/20 focus:border-indigo-500`), Bootstrap Icons (`bi bi-*`), `tabular-nums` on counts, and `font-mono` on emails/NIKs/role slugs/permissions. Avoid oversized `rounded-2xl`/`shadow-xl` or redundant card `subtitle` props (title-only headers; keep warnings in inline alert banners).
- **4-Tab Interface on Edit** (`#[Url(history: true)] public string $tab = 'profile'`):
  1. `profile`: Identity, optional Employee linkage search, Active toggle switch.
  2. `roles`: Shared `<x-admin.role-picker />` + legacy direct permissions revoke-only callout.
  3. `activity`: Telemetry metrics (Last Active, Total Hits, Distinct Routes), Top 10 routes.
  4. `security`: Password reset, direct email verification override.
- **Role-First Assignment Picker (`HasRoleCatalog` + `<x-admin.role-picker />`)**:
  - Roles are **global across modules** — never duplicate role checkboxes inside multiple module groups.
  - Backed by `App\Livewire\Admin\Users\Concerns\HasRoleCatalog` querying live DB `Role::with('permissions:id,name')`.
  - Read role descriptions **only** from `roles.description` (single source of truth; `config('permission_groups.role_descriptions')` was backfilled via `2026_12_31_153000_backfill_roles_description_from_config.php` and removed).
  - Keep cards low-noise with progressive disclosure: single toolbar row (search + `<select>` module filter + `All`/`Selected`), 3-column compact cards with `i` info toggles, auto-hiding selected summary bar with expandable effective-permissions preview, and `:original-roles="$originalRoles"` on Edit for staged unsaved diffs (refresh `$originalRoles` and `$originalDirectPermissions` after `saveRoles()`).
  - Filter using Alpine `x-show` (never unmount bound checkboxes) so hidden checked roles are preserved on save.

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
# Run user administration, role picker, super-admin, and audit log tests
# (MySQL RefreshDatabase feature tests require the Docker container)
docker exec diss-laravel.test-1 php artisan test --filter="UserIndexTest|UserRolePickerTest|SuperAdminColumnTest|AuditLogPageTest"
```
