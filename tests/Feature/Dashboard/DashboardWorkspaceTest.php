<?php

namespace Tests\Feature\Dashboard;

use App\Infrastructure\Persistence\Eloquent\Models\ApprovalRequest;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Livewire\Dashboard\Widgets\ApprovalQueue;
use App\Livewire\Dashboard\Widgets\MySubmissions;
use App\Livewire\Navigation\QuickAccess;
use App\Livewire\PurchaseRequest\QuickView;
use App\Models\UserPageVisit;
use App\Models\UserPinnedRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_quick_access_component_renders_successfully()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickAccess::class)
            ->assertStatus(200)
            ->assertSee('Quick Access');
    }

    public function test_user_can_pin_and_unpin_routes_in_sidebar_up_to_max_limit()
    {
        $user = User::factory()->create();

        $test = Livewire::actingAs($user)
            ->test(QuickAccess::class)
            ->call('pin', 'home');

        $this->assertDatabaseHas('user_pinned_routes', [
            'user_id' => $user->id,
            'route_name' => 'home',
        ]);

        $test->call('unpin', 'home');

        $this->assertDatabaseMissing('user_pinned_routes', [
            'user_id' => $user->id,
            'route_name' => 'home',
        ]);
    }

    public function test_user_cannot_exceed_max_pinned_shortcuts()
    {
        $user = User::factory()->create();

        // Pre-fill 8 pinned routes
        for ($i = 1; $i <= 8; $i++) {
            UserPinnedRoute::create([
                'user_id' => $user->id,
                'route_name' => "route.test.{$i}",
                'pinned_at' => now(),
            ]);
        }

        Livewire::actingAs($user)
            ->test(QuickAccess::class)
            ->call('pin', 'home')
            ->assertDispatched('toast', fn ($event, $params) => $params['type'] === 'warning');

        $this->assertEquals(8, UserPinnedRoute::where('user_id', $user->id)->count());
    }

    public function test_user_can_remove_a_visited_route_from_quick_access()
    {
        $user = User::factory()->create();

        UserPageVisit::create([
            'user_id' => $user->id,
            'route_name' => 'home',
            'visit_count' => 10,
            'last_visited_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(QuickAccess::class)
            ->call('removeVisit', 'home');

        $this->assertDatabaseMissing('user_page_visits', [
            'user_id' => $user->id,
            'route_name' => 'home',
        ]);
    }

    public function test_my_submissions_widget_renders_user_requests()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(MySubmissions::class)
            ->assertStatus(200)
            ->assertSee('My Recent Requests');
    }

    public function test_home_page_renders_compact_header_and_my_submissions()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/home');

        $response->assertStatus(200);
        $response->assertSee('My Recent Requests');
        // Sidebar retains Quick Access
        $response->assertSee('Quick Access');
        // Redundant home tiles should NOT be rendered
        $response->assertDontSee('Quick Launch');
    }

    public function test_approval_queue_open_quick_view_dispatches_open_approval_drawer()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ApprovalQueue::class)
            ->call('openQuickView', 123, 'pr')
            ->assertSet('selectedId', 123)
            ->assertSet('selectedType', 'pr')
            ->assertDispatched('open-approval-drawer')
            ->assertNotDispatched('open-quick-view-modal')
            ->assertDontSee('open-quick-view-drawer', false);
    }

    public function test_quick_view_ignores_open_quick_view_modal_event_without_id()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickView::class, ['embedded' => true])
            ->dispatch('open-quick-view-modal')
            ->assertSet('prId', null)
            ->assertNotDispatched('open-quick-view-drawer');
    }

    public function test_quick_view_embedded_mode_omits_standalone_drawer_wrapper()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickView::class, ['prId' => null, 'embedded' => true])
            ->assertSet('embedded', true)
            ->assertDontSee('open-quick-view-drawer', false)
            ->assertDontSee('Quick Requisition Review');
    }

    public function test_approval_queue_handles_refresh_index_event()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ApprovalQueue::class)
            ->dispatch('refresh-index')
            ->assertStatus(200);
    }
}
