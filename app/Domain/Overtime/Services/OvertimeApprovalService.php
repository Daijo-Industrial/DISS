<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Services;

use App\Domain\Overtime\Models\OvertimeForm;

final class OvertimeApprovalService
{
    /**
     * Sign/approve an overtime form.
     */
    public function sign(int $formId, int $stepId): array
    {
        $form = OvertimeForm::with('approvalRequest.steps')->find($formId);

        if (! $form) {
            return [
                'success' => false,
                'message' => 'Form not found',
            ];
        }

        $req = $form->approvalRequest;
        if (! $req || $req->status !== 'IN_REVIEW') {
            return [
                'success' => false,
                'message' => 'This form is not currently in review.',
            ];
        }

        $activeStep = $req->steps->where('sequence', $req->current_step)->first();
        if (! $activeStep || (int) $activeStep->id !== $stepId) {
            return [
                'success' => false,
                'message' => 'The selected approval step is no longer active.',
            ];
        }

        try {
            app(\App\Application\Approval\Contracts\Approvals::class)->approve($form, auth()->id());

            return [
                'success' => true,
                'message' => 'Form signed successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Reject an overtime form with a reason.
     *
     * The rejection reason is persisted by ApprovalEngine on the rejected
     * ApprovalStep.remarks so header_form_overtime.description (requester notes)
     * is never overwritten.
     */
    public function reject(int $formId, int $approvalId, string $description): array
    {
        $form = OvertimeForm::find($formId);

        if (! $form) {
            return [
                'success' => false,
                'message' => 'Form not found',
            ];
        }

        try {
            app(\App\Application\Approval\Contracts\Approvals::class)->reject($form, auth()->id(), $description);

            return [
                'success' => true,
                'message' => 'Form rejected successfully',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Reject a detail manually from server side.
     */
    public function rejectDetail(int $detailId, string $reason = 'Rejected manually by HR/Verificator'): array
    {
        $detail = \App\Domain\Overtime\Models\OvertimeFormDetail::find($detailId);

        if (! $detail) {
            return [
                'success' => false,
                'message' => 'Detail not found',
            ];
        }

        $detail->update([
            'status' => 'Rejected',
            'reason' => trim($reason),
        ]);

        return [
            'success' => true,
            'message' => 'Detail rejected successfully',
        ];
    }
}
