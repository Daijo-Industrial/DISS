---
name: super-admin-enforcement
description: "Use when checking super-admin access, guarding routes/actions, or creating super-admin test fixtures in DISS — enforces users.is_super_admin instead of the removed Spatie role."
metadata:
  origin: auto-extracted
---

# Super-Admin Enforcement (`users.is_super_admin`)

**Extracted:** 2026-12-29
**Context:** Applies across all controllers, policies, Livewire components, Artisan commands, Blade views, and tests checking super-admin privileges in DISS.

## Problem
The legacy Spatie `super-admin` role has been removed (`database/migrations/2026_12_29_132000_add_is_super_admin_to_users_table.php`). Calling `$user->hasRole('super-admin')`, `whereHas('roles', ...)`, or `$user->assignRole('super-admin')` in code or tests will fail or silently deny access.

## Solution
Use the dedicated indexed boolean column `users.is_super_admin` and its canonical helpers:

| Layer | Pattern |
|---|---|
| Model check | `$user->isSuperAdmin(): bool` |
| Eloquent scope / query | `User::superAdmins()` or `->where('is_super_admin', true)` |
| Route middleware | `'super_admin'` (`App\Http\Middleware\EnsureUserIsSuperAdmin`) |
| Global gate | `Gate::before(fn ($user, $ability) => $user->isSuperAdmin() ? true : null)` |
| Blade directive | `@superadmin ... @endsuperadmin` |
| Test factory | `User::factory()->superAdmin()->create()` |

## Example
```php
// Controller / action guard
abort_unless($request->user()?->isSuperAdmin(), 403, 'Unauthorized.');

// Recipient query in Artisan commands
$recipients = User::query()
    ->where(function ($query) {
        $query->where('is_super_admin', true)
            ->orWhereHas('department', fn ($q) => $q->whereIn('name', ['PERSONALIA', 'GA']));
    })
    ->get();

// Test fixture
$admin = User::factory()->superAdmin()->create();
```

## When to Use
- Writing or modifying authorization checks, policies, gates, or route middleware
- Querying super-admin recipients for notifications or digests
- Writing feature tests that require super-admin privileges
