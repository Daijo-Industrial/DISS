---
name: timestamp-preferences
description: "Use when formatting dates or timestamps in DISS Blade views, tables, or account settings — uses TimestampFormatter and user preference directives."
metadata:
  origin: auto-extracted
---

# User Timestamp & Timezone Preferences

**Extracted:** 2026-12-29
**Context:** Applies when displaying dates/times in Blade views, DataTables, or extending `AccountSettingsPage` preferences in DISS.

## Problem
Hardcoded `->format('d-m-Y')` or ad-hoc timezone conversions ignore per-user display preferences and risk double-shifting timestamps (database datetimes are already stored in `Asia/Jakarta` / GMT+7).

## Solution
1. Store user display preferences in the `users.preferences` JSON column (`date_format`, `time_format`, `timezone`).
2. Format via `App\Support\TimestampFormatter` (defaults: `Y-m-d`, `H:i:s`, `Asia/Jakarta`). Allowed options are whitelisted in `DATE_FORMATS`, `TIME_FORMATS`, and `TIMEZONES` (`Asia/Jakarta`, `Asia/Makassar`, `Asia/Jayapura`, `UTC`).
3. Use the registered Blade directives in views:
   - `@userDate($value)`
   - `@userTime($value)`
   - `@userDatetime($value)`
   - `@formatDate($value)` (now delegates to `TimestampFormatter::date()`)
4. Never chain `addHours(7)` or blind `setTimezone('Asia/Jakarta')` on Eloquent attributes before passing them to `TimestampFormatter`.

## Example
```blade
<span class="text-xs text-slate-500">@userDatetime($row->created_at)</span>
```

```php
// Programmatic usage (e.g. DataTables / exports / live previews)
$formatted = \App\Support\TimestampFormatter::datetime($record->created_at, $user);
$preview = \App\Support\TimestampFormatter::preview('d M Y', 'H:i', 'Asia/Makassar');
```

## When to Use
- Displaying timestamps in Blade views, audit logs, tables, or reports
- Adding new formatting/locale preferences to `users.preferences`
- Fixing timezone shift bugs in UI displays
