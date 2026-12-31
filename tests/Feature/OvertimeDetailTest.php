<?php

namespace Tests\Feature;

use App\Domain\Overtime\Models\OvertimeForm;
use App\Domain\Overtime\Models\OvertimeFormDetail;
use App\Domain\Overtime\Services\OvertimeApprovalService;
use App\Domain\Overtime\Services\OvertimeJPayrollService;
use App\Infrastructure\Persistence\Eloquent\Models\ApprovalRequest;
use App\Infrastructure\Persistence\Eloquent\Models\ApprovalStep;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Livewire\Overtime\Detail;
use Database\Factories\OvertimeFormDetailFactory;
use Database\Factories\OvertimeFormFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OvertimeDetailTest extends TestCase
{
    use RefreshDatabase;

    private function grantPermission(User $user, string $permission): void
    {
        $perm = Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $user->givePermissionTo($perm);
    }

    private function createApprovalFlow(
        OvertimeForm $form,
        string $status = 'IN_REVIEW',
        string $roleSlug = 'department-head',
        int $currentStep = 1
    ): array {
        $request = ApprovalRequest::create([
            'approvable_type' => $form->getMorphClass(),
            'approvable_id' => $form->id,
            'status' => $status,
            'current_step' => $currentStep,
            'submitted_by' => $form->user_id,
            'submitted_at' => now(),
        ]);

        $role = Role::firstOrCreate(['name' => $roleSlug, 'guard_name' => 'web']);

        $step = ApprovalStep::create([
            'approval_request_id' => $request->id,
            'sequence' => 1,
            'approver_type' => 'role',
            'approver_id' => $role->id,
            'approver_snapshot_role_slug' => $roleSlug,
            'approver_snapshot_label' => 'Department Head',
            'status' => $status === 'APPROVED' ? 'APPROVED' : ($status === 'REJECTED' ? 'REJECTED' : 'PENDING'),
            'acted_at' => $status === 'IN_REVIEW' ? null : now(),
            'remarks' => $status === 'REJECTED' ? 'Insufficient budget' : null,
        ]);

        return [$request, $step];
    }

    public function test_unauthorized_user_cannot_view_another_users_overtime_form(): void
    {
        $creator = User::factory()->create();
        $stranger = User::factory()->create();
        $form = OvertimeFormFactory::new()->create(['user_id' => $creator->id]);
        $this->createApprovalFlow($form, 'IN_REVIEW');

        $this->actingAs($stranger);

        Livewire::test(Detail::class, ['id' => $form->id])
            ->assertForbidden();
    }

    public function test_creator_and_reviewers_can_view_overtime_form(): void
    {
        $creator = User::factory()->create();
        $reviewer = User::factory()->create();
        $this->grantPermission($reviewer, 'overtime.review');
        $payroll = User::factory()->create();
        $this->grantPermission($payroll, 'overtime.push-to-payroll');

        $form = OvertimeFormFactory::new()->create(['user_id' => $creator->id]);
        $this->createApprovalFlow($form, 'IN_REVIEW');

        $this->actingAs($creator);
        Livewire::test(Detail::class, ['id' => $form->id])->assertOk();

        $this->actingAs($reviewer);
        Livewire::test(Detail::class, ['id' => $form->id])->assertOk();

        $this->actingAs($payroll);
        Livewire::test(Detail::class, ['id' => $form->id])->assertOk();
    }

    public function test_cross_form_detail_mutations_are_rejected(): void
    {
        $payrollUser = User::factory()->create();
        $this->grantPermission($payrollUser, 'overtime.push-to-payroll');

        $formA = OvertimeFormFactory::new()->create();
        $this->createApprovalFlow($formA, 'APPROVED');

        $formB = OvertimeFormFactory::new()->create();
        $this->createApprovalFlow($formB, 'APPROVED');
        $detailFromB = OvertimeFormDetailFactory::new()->create([
            'header_id' => $formB->id,
            'NIK' => '10002',
            'is_processed' => 0,
            'status' => null,
        ]);

        $this->actingAs($payrollUser);

        foreach (['pushDetail', 'unpushDetail', 'openDetailRejectModal'] as $method) {
            try {
                Livewire::test(Detail::class, ['id' => $formA->id])
                    ->call($method, $detailFromB->id);
                $this->fail("Expected ModelNotFoundException for cross-form {$method}");
            } catch (ModelNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_payroll_actions_are_blocked_when_form_is_not_approved(): void
    {
        $payrollUser = User::factory()->create();
        $this->grantPermission($payrollUser, 'overtime.push-to-payroll');

        $form = OvertimeFormFactory::new()->create();
        $this->createApprovalFlow($form, 'IN_REVIEW');
        $detail = OvertimeFormDetailFactory::new()->create([
            'header_id' => $form->id,
            'NIK' => '10001',
            'is_processed' => 0,
            'status' => null,
        ]);

        $this->actingAs($payrollUser);

        Livewire::test(Detail::class, ['id' => $form->id])
            ->call('pushDetail', $detail->id)
            ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'error')
            ->call('openDetailRejectModal', $detail->id)
            ->assertSet('showDetailRejectModal', false)
            ->call('pushAll')
            ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'error');
    }

    public function test_open_reject_modal_requires_reject_permission(): void
    {
        $creator = User::factory()->create();
        $form = OvertimeFormFactory::new()->create(['user_id' => $creator->id]);
        [, $step] = $this->createApprovalFlow($form, 'IN_REVIEW');

        $this->actingAs($creator);

        Livewire::test(Detail::class, ['id' => $form->id])
            ->call('openRejectModal', $step->id)
            ->assertForbidden();
    }

    public function test_form_reject_validation_keeps_modal_open_and_preserves_description(): void
    {
        $role = Role::firstOrCreate(['name' => 'department-head', 'guard_name' => 'web']);
        $approver = User::factory()->create();
        $approver->assignRole($role);
        $this->grantPermission($approver, 'overtime.approve');
        $this->grantPermission($approver, 'overtime.view-all');

        $form = OvertimeFormFactory::new()->create([
            'description' => 'Original requester notes',
        ]);
        [, $step] = $this->createApprovalFlow($form, 'IN_REVIEW', 'department-head');

        $this->actingAs($approver);

        Livewire::test(Detail::class, ['id' => $form->id])
            ->call('openRejectModal', $step->id)
            ->assertSet('showRejectModal', true)
            ->set('rejectReason', 'no')
            ->call('submitReject')
            ->assertHasErrors(['rejectReason' => 'min'])
            ->assertSet('showRejectModal', true);

        // Verify service does not overwrite header.description
        $service = app(OvertimeApprovalService::class);
        $result = $service->reject($form->id, $step->id, 'Over budget for this week');
        $this->assertTrue($result['success'], $result['message'] ?? 'Reject failed');

        $form->refresh();
        $this->assertSame('Original requester notes', $form->description);

        $step->refresh();
        $this->assertSame('REJECTED', $step->status);
        $this->assertSame('Over budget for this week', $step->remarks);
    }

    public function test_sign_fails_when_step_id_does_not_match_active_step(): void
    {
        $role = Role::firstOrCreate(['name' => 'department-head', 'guard_name' => 'web']);
        $approver = User::factory()->create();
        $approver->assignRole($role);
        $this->grantPermission($approver, 'overtime.approve');
        $this->grantPermission($approver, 'overtime.view-all');

        $form = OvertimeFormFactory::new()->create();
        $this->createApprovalFlow($form, 'IN_REVIEW', 'department-head');

        $this->actingAs($approver);

        Livewire::test(Detail::class, ['id' => $form->id])
            ->call('sign', 999999)
            ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'error'
                && str_contains($params['message'] ?? '', 'no longer active'));
    }

    public function test_detail_reject_modal_validates_reason_and_syncs_header_is_push(): void
    {
        $payrollUser = User::factory()->create();
        $this->grantPermission($payrollUser, 'overtime.push-to-payroll');

        $form = OvertimeFormFactory::new()->create(['is_push' => 0]);
        $this->createApprovalFlow($form, 'APPROVED');
        $detail = OvertimeFormDetailFactory::new()->create([
            'header_id' => $form->id,
            'NIK' => '10003',
            'is_processed' => 0,
            'status' => null,
        ]);

        $this->actingAs($payrollUser);

        Livewire::test(Detail::class, ['id' => $form->id])
            ->call('openDetailRejectModal', $detail->id)
            ->assertSet('showDetailRejectModal', true)
            ->set('detailRejectReason', 'bad')
            ->call('submitDetailReject')
            ->assertHasErrors(['detailRejectReason' => 'min'])
            ->assertSet('showDetailRejectModal', true)
            ->set('detailRejectReason', 'No matching fingerprint log')
            ->call('submitDetailReject')
            ->assertSet('showDetailRejectModal', false)
            ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'success');

        $detail->refresh();
        $form->refresh();
        $this->assertSame('Rejected', $detail->status);
        $this->assertSame('No matching fingerprint log', $detail->reason);
        $this->assertSame(1, (int) $form->is_push);
    }

    public function test_unpush_resets_header_is_push_to_zero(): void
    {
        Http::fake([
            '*' => Http::response(['status' => '200', 'msg' => 'Deleted'], 200),
        ]);

        $form = OvertimeFormFactory::new()->create(['is_push' => 1]);
        $detail = OvertimeFormDetailFactory::new()->create([
            'header_id' => $form->id,
            'NIK' => '10004',
            'is_processed' => 1,
            'status' => 'Approved',
            'payroll_voucher_id' => 'VOUCH-001',
            'start_date' => '2026-12-20',
            'start_time' => '17:00:00',
            'end_date' => '2026-12-20',
            'end_time' => '20:00:00',
            'break' => 0,
        ]);

        $service = app(OvertimeJPayrollService::class);
        $result = $service->removeSingleDetail($detail);

        $this->assertTrue($result['success']);
        $detail->refresh();
        $form->refresh();
        $this->assertSame(0, (int) $detail->is_processed);
        $this->assertNull($detail->payroll_voucher_id);
        $this->assertSame(0, (int) $form->is_push);
    }

    public function test_duration_metrics_and_remarks_tooltip_render(): void
    {
        $creator = User::factory()->create();
        $form = OvertimeFormFactory::new()->create(['user_id' => $creator->id]);
        $this->createApprovalFlow($form, 'REJECTED');

        OvertimeFormDetailFactory::new()->create([
            'header_id' => $form->id,
            'NIK' => '10005',
            'start_date' => '2026-12-20',
            'start_time' => '08:00:00',
            'end_date' => '2026-12-20',
            'end_time' => '21:30:00',
            'break' => 30, // 13.00h net (>12h)
            'job_desc' => 'Urgent machine repair',
            'remarks' => 'Special remark tooltip',
        ]);

        $this->actingAs($creator);

        Livewire::test(Detail::class, ['id' => $form->id])
            ->assertSee('Insufficient budget')
            ->assertSee('13.00h')
            ->assertSee('>12h')
            ->assertSee('title="Special remark tooltip"', false);
    }
}
