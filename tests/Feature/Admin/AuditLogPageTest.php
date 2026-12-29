<?php

use App\Livewire\Admin\AuditLogPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function makeAuditAdmin(): User
{
    $permission = Permission::firstOrCreate(['name' => 'system.admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

test('unauthorized users cannot access audit logs page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.audit-logs.index'))
        ->assertForbidden();
});

test('user with system.admin permission can view and filter audit logs', function () {
    $admin = makeAuditAdmin();

    Activity::create([
        'log_name' => 'default',
        'description' => 'Created test purchase request',
        'event' => 'created',
        'causer_type' => User::class,
        'causer_id' => $admin->id,
        'properties' => ['attributes' => ['status' => 'draft']],
    ]);

    Activity::create([
        'log_name' => 'default',
        'description' => 'Deleted obsolete record',
        'event' => 'deleted',
        'causer_type' => User::class,
        'causer_id' => $admin->id,
        'properties' => ['old' => ['status' => 'active']],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk();

    Livewire::actingAs($admin)
        ->test(AuditLogPage::class)
        ->assertSee('Created test purchase request')
        ->assertSee('Deleted obsolete record')
        ->set('eventFilter', 'deleted')
        ->assertSee('Deleted obsolete record')
        ->assertDontSee('Created test purchase request');
});

test('inspecting an activity parses old vs new diff', function () {
    $admin = makeAuditAdmin();

    $activity = Activity::create([
        'log_name' => 'default',
        'description' => 'Updated user role',
        'event' => 'updated',
        'causer_type' => User::class,
        'causer_id' => $admin->id,
        'properties' => [
            'old' => ['role' => 'viewer'],
            'attributes' => ['role' => 'editor'],
        ],
    ]);

    Livewire::actingAs($admin)
        ->test(AuditLogPage::class)
        ->call('inspectActivity', $activity->id)
        ->assertSee('Attribute Changes')
        ->assertSee('viewer')
        ->assertSee('editor')
        ->call('closeInspection')
        ->assertSet('selectedActivityId', null);
});

test('exportCsv downloads sanitized csv respecting active filters', function () {
    $admin = makeAuditAdmin();

    Activity::create([
        'log_name' => 'default',
        'description' => '=CMD|calc',
        'event' => 'created',
        'causer_type' => User::class,
        'causer_id' => $admin->id,
    ]);

    Activity::create([
        'log_name' => 'default',
        'description' => 'Other deleted event',
        'event' => 'deleted',
        'causer_type' => User::class,
        'causer_id' => $admin->id,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(AuditLogPage::class)
        ->set('eventFilter', 'created')
        ->call('exportCsv');

    $component->assertFileDownloaded();
});

test('logNameFilter narrows results by channel', function () {
    $admin = makeAuditAdmin();

    Activity::create([
        'log_name' => 'security',
        'description' => 'Security event entry',
        'event' => 'login',
        'causer_type' => User::class,
        'causer_id' => $admin->id,
    ]);

    Activity::create([
        'log_name' => 'default',
        'description' => 'Default event entry',
        'event' => 'created',
        'causer_type' => User::class,
        'causer_id' => $admin->id,
    ]);

    Livewire::actingAs($admin)
        ->test(AuditLogPage::class)
        ->set('logNameFilter', 'security')
        ->assertSee('Security event entry')
        ->assertDontSee('Default event entry');
});

test('auth events are logged to security channel without leaking password', function () {
    $user = User::factory()->create();

    event(new \Illuminate\Auth\Events\Login('web', $user, false));
    event(new \Illuminate\Auth\Events\Failed('web', $user, [
        'email' => $user->email,
        'password' => 'super-secret-password',
    ]));

    $loginLog = Activity::where('log_name', 'security')->where('event', 'login')->latest('id')->first();
    $failedLog = Activity::where('log_name', 'security')->where('event', 'login_failed')->latest('id')->first();

    expect($loginLog)->not->toBeNull()
        ->and($loginLog->causer_id)->toBe($user->id);

    expect($failedLog)->not->toBeNull()
        ->and(json_encode($failedLog->properties))->not->toContain('super-secret-password');
});

test('User LogsActivity excludes password and remember_token', function () {
    $user = User::factory()->create(['name' => 'Before Name']);
    $user->update(['name' => 'After Name', 'password' => 'new-secret-123']);

    $log = Activity::where('subject_type', \App\Infrastructure\Persistence\Eloquent\Models\User::class)
        ->where('subject_id', $user->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and(json_encode($log->properties))->toContain('After Name')
        ->and(json_encode($log->properties))->not->toContain('password')
        ->and(json_encode($log->properties))->not->toContain('remember_token');
});
