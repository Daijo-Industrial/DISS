---
name: spatie-activitylog-uuid
description: "Use when adding Spatie LogsActivity to UUID-keyed models or writing audit logs in DISS — documents string(36) subject_id requirement and unified security log pattern."
metadata:
  origin: auto-extracted
---

# Spatie ActivityLog UUID Compatibility & Security Logging

**Extracted:** 2026-12-29
**Context:** Applies when enabling `Spatie\Activitylog\Traits\LogsActivity` on Eloquent models, querying `activity_log`, or logging authentication/security events in DISS.

## Problem
Models using `HasUuids` (such as `Vehicle`) store 36-character UUID strings as their primary key. With Spatie's default `unsignedBigInteger('subject_id')` schema, saving or updating a UUID-keyed model with `LogsActivity` fails at the database layer.

## Solution
1. Keep `activity_log.subject_id` as `string(36)` nullable (see `database/migrations/2026_12_29_153000_change_subject_id_to_string_in_activity_log_table.php`).
2. Log all audit events exclusively to Spatie's `activity_log` table (legacy `activity_logs` table and `App\Models\ActivityLog` are dropped).
3. Cast `$model->id` to `(string)` when asserting `subject_id` in tests.
4. Log authentication events (`Login`, `Logout`, `Failed`, `PasswordReset`) under log name `security` via `app/Listeners/LogAuthActivity.php`.

## Example
```php
// Migration invariant
Schema::connection(config('activitylog.database_connection'))
    ->table(config('activitylog.table_name'), function (Blueprint $table) {
        $table->string('subject_id', 36)->nullable()->change();
    });

// Test assertion for UUID-keyed models
$this->assertDatabaseHas(config('activitylog.table_name', 'activity_log'), [
    'subject_type' => Vehicle::class,
    'subject_id' => (string) $this->vehicle->id,
    'event' => 'updated',
]);
```

## When to Use
- Adding `LogsActivity` to a new or existing Eloquent model (especially `HasUuids` models)
- Writing migrations touching `activity_log`
- Building audit log views, retention commands (`DeleteOldActivityLogs`), or auth event listeners
