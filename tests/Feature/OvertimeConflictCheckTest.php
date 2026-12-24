<?php

namespace Tests\Feature;

use App\Domain\Overtime\Models\OvertimeForm;
use App\Domain\Overtime\Models\OvertimeFormDetail;
use App\Infrastructure\Persistence\Eloquent\Models\ApprovalRequest;
use App\Services\OvertimeFormService;
use Database\Factories\OvertimeFormDetailFactory;
use Database\Factories\OvertimeFormFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OvertimeConflictCheckTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovalRequest(OvertimeForm $form, string $status): ApprovalRequest
    {
        return ApprovalRequest::create([
            'approvable_type' => $form->getMorphClass(),
            'approvable_id' => $form->id,
            'status' => $status,
            'current_step' => 1,
            'submitted_by' => $form->user_id,
            'submitted_at' => now(),
        ]);
    }

    private function createDetailForForm(OvertimeForm $form, array $overrides = []): OvertimeFormDetail
    {
        return OvertimeFormDetailFactory::new()->create(array_merge([
            'header_id' => $form->id,
            'NIK' => '10001',
            'name' => 'John Doe',
            'overtime_date' => '2026-12-20',
            'start_date' => '2026-12-20',
            'start_time' => '17:00:00',
            'end_date' => '2026-12-20',
            'end_time' => '20:00:00',
            'break' => 0,
            'status' => null,
            'payroll_voucher_id' => null,
        ], $overrides));
    }

    public function test_scope_excludes_rejected_and_cancelled_headers(): void
    {
        $rejectedForm = OvertimeFormFactory::new()->create();
        $this->createApprovalRequest($rejectedForm, 'REJECTED');
        $rejectedDetail = $this->createDetailForForm($rejectedForm, ['NIK' => '10001']);

        $cancelledForm = OvertimeFormFactory::new()->create();
        $this->createApprovalRequest($cancelledForm, 'CANCELLED');
        $cancelledDetail = $this->createDetailForForm($cancelledForm, ['NIK' => '10002']);

        $canceledForm = OvertimeFormFactory::new()->create();
        $this->createApprovalRequest($canceledForm, 'CANCELED');
        $canceledDetail = $this->createDetailForForm($canceledForm, ['NIK' => '10003']);

        $ids = OvertimeFormDetail::query()->activeForConflictCheck()->pluck('id')->all();

        $this->assertNotContains($rejectedDetail->id, $ids);
        $this->assertNotContains($cancelledDetail->id, $ids);
        $this->assertNotContains($canceledDetail->id, $ids);
    }

    public function test_scope_excludes_rejected_detail_rows_case_insensitively(): void
    {
        $form = OvertimeFormFactory::new()->create();
        $this->createApprovalRequest($form, 'APPROVED');

        $rejectedTitleCase = $this->createDetailForForm($form, ['NIK' => '10001', 'status' => 'Rejected']);
        $rejectedLowerCase = $this->createDetailForForm($form, ['NIK' => '10002', 'status' => 'rejected']);
        $activeApproved = $this->createDetailForForm($form, ['NIK' => '10003', 'status' => 'Approved']);
        $activeNull = $this->createDetailForForm($form, ['NIK' => '10004', 'status' => null]);

        $ids = OvertimeFormDetail::query()->activeForConflictCheck()->pluck('id')->all();

        $this->assertNotContains($rejectedTitleCase->id, $ids);
        $this->assertNotContains($rejectedLowerCase->id, $ids);
        $this->assertContains($activeApproved->id, $ids);
        $this->assertContains($activeNull->id, $ids);
    }

    public function test_scope_excludes_soft_deleted_headers(): void
    {
        $form = OvertimeFormFactory::new()->create();
        $detail = $this->createDetailForForm($form);
        $form->delete();

        $ids = OvertimeFormDetail::query()
            ->join('header_form_overtime', 'detail_form_overtime.header_id', '=', 'header_form_overtime.id')
            ->activeForConflictCheck()
            ->pluck('detail_form_overtime.id')
            ->all();

        $this->assertNotContains($detail->id, $ids);
    }

    public function test_scope_keeps_active_headers_blocking(): void
    {
        $inReviewForm = OvertimeFormFactory::new()->create();
        $this->createApprovalRequest($inReviewForm, 'IN_REVIEW');
        $inReviewDetail = $this->createDetailForForm($inReviewForm, ['NIK' => '10001']);

        $returnedForm = OvertimeFormFactory::new()->create();
        $this->createApprovalRequest($returnedForm, 'RETURNED');
        $returnedDetail = $this->createDetailForForm($returnedForm, ['NIK' => '10002']);

        $approvedForm = OvertimeFormFactory::new()->create();
        $this->createApprovalRequest($approvedForm, 'APPROVED');
        $approvedDetail = $this->createDetailForForm($approvedForm, ['NIK' => '10003']);

        $draftForm = OvertimeFormFactory::new()->create();
        $draftDetail = $this->createDetailForForm($draftForm, ['NIK' => '10004']);

        $ids = OvertimeFormDetail::query()
            ->join('header_form_overtime', 'detail_form_overtime.header_id', '=', 'header_form_overtime.id')
            ->activeForConflictCheck()
            ->pluck('detail_form_overtime.id')
            ->all();

        $this->assertContains($inReviewDetail->id, $ids);
        $this->assertContains($returnedDetail->id, $ids);
        $this->assertContains($approvedDetail->id, $ids);
        $this->assertContains($draftDetail->id, $ids);
    }

    public function test_service_allows_recreating_overtime_after_previous_form_rejected(): void
    {
        $previousForm = OvertimeFormFactory::new()->create(['is_after_hour' => 1]);
        $this->createApprovalRequest($previousForm, 'REJECTED');
        $this->createDetailForForm($previousForm, [
            'NIK' => '10001',
            'overtime_date' => '2026-12-20',
            'start_date' => '2026-12-20',
            'start_time' => '17:00:00',
            'end_date' => '2026-12-20',
            'end_time' => '20:00:00',
        ]);

        $newForm = OvertimeFormFactory::new()->create(['is_after_hour' => 1]);

        $method = new \ReflectionMethod(OvertimeFormService::class, 'createManualDetails');
        $method->setAccessible(true);

        $createdCount = $method->invoke(null, [[
            'nik' => '10001',
            'name' => 'John Doe',
            'overtime_date' => '2026-12-20',
            'job_desc' => 'Re-submitted overtime',
            'start_date' => '2026-12-20',
            'start_time' => '17:00',
            'end_date' => '2026-12-20',
            'end_time' => '20:00',
            'break' => 0,
            'remarks' => 'Resubmission after rejection',
        ]], $newForm->id, true);

        $this->assertSame(1, $createdCount);
    }

    public function test_service_still_blocks_duplicate_against_active_in_review_form(): void
    {
        $previousForm = OvertimeFormFactory::new()->create(['is_after_hour' => 1]);
        $this->createApprovalRequest($previousForm, 'IN_REVIEW');
        $this->createDetailForForm($previousForm, [
            'NIK' => '10001',
            'overtime_date' => '2026-12-20',
            'start_date' => '2026-12-20',
            'start_time' => '17:00:00',
            'end_date' => '2026-12-20',
            'end_time' => '20:00:00',
        ]);

        $newForm = OvertimeFormFactory::new()->create(['is_after_hour' => 1]);

        $method = new \ReflectionMethod(OvertimeFormService::class, 'createManualDetails');
        $method->setAccessible(true);

        $createdCount = $method->invoke(null, [[
            'nik' => '10001',
            'name' => 'John Doe',
            'overtime_date' => '2026-12-20',
            'job_desc' => 'Duplicate overtime',
            'start_date' => '2026-12-20',
            'start_time' => '17:00',
            'end_date' => '2026-12-20',
            'end_time' => '20:00',
            'break' => 0,
            'remarks' => 'Should be skipped',
        ]], $newForm->id, true);

        $this->assertSame(0, $createdCount);
    }
}
