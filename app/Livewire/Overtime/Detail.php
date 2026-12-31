<?php

namespace App\Livewire\Overtime;

use App\Application\Overtime\Presenters\OvertimePresenter;
use App\Domain\Overtime\Models\OvertimeForm;
use App\Domain\Overtime\Models\OvertimeFormDetail;
use App\Domain\Overtime\Services\OvertimeApprovalService;
use App\Domain\Overtime\Services\OvertimeJPayrollService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('new.layouts.app')]
class Detail extends Component
{
    public OvertimeForm $form;

    public int $formId;

    // Form-level reject modal state
    public bool $showRejectModal = false;

    public string $rejectReason = '';

    public ?int $rejectApprovalId = null;

    // Detail-level reject modal state
    public bool $showDetailRejectModal = false;

    public string $detailRejectReason = '';

    public ?int $detailRejectId = null;

    protected OvertimeApprovalService $approvalService;

    protected OvertimeJPayrollService $jPayrollService;

    public function boot(
        OvertimeApprovalService $approvalService,
        OvertimeJPayrollService $jPayrollService
    ): void {
        $this->approvalService = $approvalService;
        $this->jPayrollService = $jPayrollService;
    }

    public function mount(int $id): void
    {
        $this->formId = $id;
        $this->loadForm();
    }

    public function loadForm(): void
    {
        $this->form = OvertimeForm::with([
            'user',
            'department',
            'approvalRequest.steps',
            'details.actualOvertimeDetail',
            'details.employee',
            'failedDetails',
        ])->withCount([
            'details',
            'processedDetails as processed_count',
            'failedDetails as failed_count',
        ])->findOrFail($this->formId);

        $this->authorize('view', $this->form);
    }

    // ── Approval actions ─────────────────────────────────────────────────────

    public function sign(int $stepId): void
    {
        $this->authorize('approve', $this->form);

        $result = $this->approvalService->sign($this->formId, $stepId);

        if ($result['success']) {
            $this->loadForm();
            $this->dispatch('toast', type: 'success', message: $result['message']);
        } else {
            $this->dispatch('toast', type: 'error', message: $result['message']);
        }
    }

    public function openRejectModal(int $approvalId): void
    {
        $this->authorize('reject', $this->form);

        $this->rejectApprovalId = $approvalId;
        $this->rejectReason = '';
        $this->resetValidation(['rejectReason']);
        $this->showRejectModal = true;
    }

    public function closeRejectModal(): void
    {
        $this->showRejectModal = false;
        $this->rejectApprovalId = null;
        $this->rejectReason = '';
        $this->resetValidation(['rejectReason']);
    }

    public function submitReject(): void
    {
        $this->authorize('reject', $this->form);
        $this->validate([
            'rejectReason' => 'required|string|min:5',
        ], [
            'rejectReason.required' => 'Please provide a rejection reason.',
            'rejectReason.min' => 'Rejection reason must be at least 5 characters.',
        ]);

        if (! $this->rejectApprovalId) {
            $this->dispatch('toast', type: 'error', message: 'No active approval step selected.');

            return;
        }

        $result = $this->approvalService->reject(
            $this->formId,
            $this->rejectApprovalId,
            $this->rejectReason,
        );

        if ($result['success']) {
            $this->closeRejectModal();
            $this->loadForm();
            $this->dispatch('toast', type: 'success', message: $result['message']);
        } else {
            $this->dispatch('toast', type: 'error', message: $result['message']);
        }
    }

    // ── JPayroll & detail-level actions ──────────────────────────────────────

    public function pushDetail(int $detailId): void
    {
        $this->authorize('pushToPayroll', $this->form);

        if (! $this->ensureFormApproved()) {
            return;
        }

        $detail = $this->findScopedDetail($detailId);
        $result = $this->jPayrollService->pushSingleDetail($detail);

        $this->loadForm();
        $this->dispatch(
            'toast',
            type: $result['success'] ? 'success' : 'error',
            message: $result['message']
        );
    }

    public function unpushDetail(int $detailId): void
    {
        $this->authorize('pushToPayroll', $this->form);

        if (! $this->ensureFormApproved()) {
            return;
        }

        $detail = $this->findScopedDetail($detailId);
        $result = $this->jPayrollService->removeSingleDetail($detail);

        $this->loadForm();
        $this->dispatch(
            'toast',
            type: $result['success'] ? 'success' : 'error',
            message: $result['message']
        );
    }

    public function openDetailRejectModal(int $detailId): void
    {
        $this->authorize('pushToPayroll', $this->form);

        if (! $this->ensureFormApproved()) {
            return;
        }

        $detail = $this->findScopedDetail($detailId);

        if ((int) $detail->is_processed === 1) {
            $this->dispatch('toast', type: 'error', message: 'Cannot reject a detail that is already synced to JPayroll.');

            return;
        }

        $this->detailRejectId = $detail->id;
        $this->detailRejectReason = '';
        $this->resetValidation(['detailRejectReason']);
        $this->showDetailRejectModal = true;
    }

    public function closeDetailRejectModal(): void
    {
        $this->showDetailRejectModal = false;
        $this->detailRejectId = null;
        $this->detailRejectReason = '';
        $this->resetValidation(['detailRejectReason']);
    }

    public function submitDetailReject(): void
    {
        $this->authorize('pushToPayroll', $this->form);

        if (! $this->ensureFormApproved()) {
            return;
        }

        $this->validate([
            'detailRejectReason' => 'required|string|min:5',
        ], [
            'detailRejectReason.required' => 'Please provide a rejection reason.',
            'detailRejectReason.min' => 'Rejection reason must be at least 5 characters.',
        ]);

        if (! $this->detailRejectId) {
            $this->dispatch('toast', type: 'error', message: 'No overtime detail selected.');

            return;
        }

        $detail = $this->findScopedDetail($this->detailRejectId);

        if ((int) $detail->is_processed === 1) {
            $this->closeDetailRejectModal();
            $this->dispatch('toast', type: 'error', message: 'Cannot reject a detail that is already synced to JPayroll.');

            return;
        }

        $result = $this->approvalService->rejectDetail($detail->id, $this->detailRejectReason);
        $this->jPayrollService->checkAndUpdateHeaderPushStatus($this->formId);

        if ($result['success']) {
            $this->closeDetailRejectModal();
            $this->loadForm();
            $this->dispatch('toast', type: 'success', message: 'Detail rejected successfully.');
        } else {
            $this->dispatch('toast', type: 'error', message: $result['message']);
        }
    }

    public function pushAll(): void
    {
        $this->authorize('pushToPayroll', $this->form);

        if (! $this->ensureFormApproved()) {
            return;
        }

        $result = $this->jPayrollService->pushAllDetails($this->formId);

        $this->loadForm();
        $this->dispatch(
            'toast',
            type: $result['success'] ? 'success' : 'error',
            message: $result['message'] . " ({$result['total_success']} ok, {$result['total_failed']} failed)"
        );
    }

    // ── Guards & helpers ─────────────────────────────────────────────────────

    private function findScopedDetail(int $detailId): OvertimeFormDetail
    {
        return $this->form->details()->findOrFail($detailId);
    }

    private function ensureFormApproved(): bool
    {
        if (strtoupper($this->form->workflow_status) !== 'APPROVED') {
            $this->dispatch('toast', type: 'error', message: 'This action is only allowed once the form is approved.');

            return false;
        }

        return true;
    }

    // ── Computed properties ──────────────────────────────────────────────────

    /**
     * Build approval timeline for the view using Unified Engine data.
     */
    public function getTimelineProperty(): array
    {
        $req = $this->form->approvalRequest;

        $timeline = [];

        // 1. Prepend the Creator (Requester) as the first step
        $timeline[] = [
            'label' => 'Requested by',
            'approver_name' => $this->form->user?->name ?? 'Unknown',
            'status' => 'approved', // Creation counts as an initial "approval"
            'signed_at' => $this->form->created_at,
            'signature_path' => $this->form->user?->signature_path,
            'step_order' => 0,
            'is_current' => false,
            'can_sign' => false,
            'step_id' => null,
            'approval_id' => null,
            'sequence' => 0,
        ];

        if (! $req) {
            return $timeline;
        }

        $steps = $req->steps->sortBy('sequence')->map(function ($step) use ($req) {
            // Read status DIRECTLY from the step row (engine stores APPROVED/REJECTED/PENDING).
            $rawStatus = strtolower($step->status ?? 'pending');

            $status = match ($rawStatus) {
                'approved' => 'approved',
                'rejected' => 'rejected',
                'canceled', 'cancelled' => 'rejected',
                default => 'pending',
            };

            $isCurrent = $req->current_step === $step->sequence && $req->status === 'IN_REVIEW';
            $roleSlug = $step->approver_snapshot_role_slug ?? 'approver';
            $signedAt = in_array($status, ['approved', 'rejected']) ? $step->acted_at : null;

            return [
                'step_order' => $step->sequence,
                'role_slug' => $roleSlug,
                'label' => $step->approver_label ?? ucwords(str_replace(['-', '_'], ' ', $roleSlug)),
                'status' => $status,
                'is_current' => $isCurrent,
                'approver_name' => $step->approver_name,
                'signed_at' => $signedAt,
                'signature_path' => $step->signature_url,
                'approval_id' => $step->id,
                'step_id' => $step->id,
                'can_sign' => $isCurrent && Auth::user()->can('approve', $this->form),
            ];
        });

        return array_merge($timeline, $steps->toArray());
    }

    /**
     * Latest rejection details from the unified approval engine steps.
     */
    public function getRejectionInfoProperty(): ?array
    {
        if (strtoupper($this->form->workflow_status) !== 'REJECTED') {
            return null;
        }

        $rejectedStep = $this->form->approvalRequest?->steps
            ?->filter(fn ($step) => strtoupper($step->status ?? '') === 'REJECTED')
            ->sortByDesc('acted_at')
            ->first();

        if (! $rejectedStep) {
            return null;
        }

        return [
            'reason' => $rejectedStep->remarks ?: 'No rejection reason provided.',
            'by' => $rejectedStep->approver_name ?? 'Approver',
            'at' => $rejectedStep->acted_at,
        ];
    }

    /**
     * Calculate per-row net overtime duration, >12h warning flag, and form totals.
     */
    public function getDetailMetricsProperty(): array
    {
        $rows = [];
        $totalMinutes = 0;
        $over12hCount = 0;

        foreach ($this->form->details as $detail) {
            $minutes = null;

            if ($detail->start_date && $detail->start_time && $detail->end_date && $detail->end_time) {
                try {
                    $start = Carbon::parse($detail->start_date . ' ' . $detail->start_time);
                    $end = Carbon::parse($detail->end_date . ' ' . $detail->end_time);
                    $grossMinutes = $start->diffInMinutes($end, false);
                    $breakMinutes = max(0, (int) ($detail->break ?? 0));
                    $minutes = max(0, $grossMinutes - $breakMinutes);
                } catch (\Throwable) {
                    $minutes = null;
                }
            }

            $hours = $minutes !== null ? round($minutes / 60, 2) : null;
            $isOver12h = $minutes !== null && $minutes > 720;

            if ($minutes !== null) {
                $totalMinutes += $minutes;
            }

            if ($isOver12h) {
                $over12hCount++;
            }

            $rows[$detail->id] = [
                'minutes' => $minutes,
                'hours' => $hours,
                'label' => $hours !== null ? number_format($hours, 2) . 'h' : '-',
                'is_over_12h' => $isOver12h,
            ];
        }

        return [
            'rows' => $rows,
            'total_minutes' => $totalMinutes,
            'total_hours' => round($totalMinutes / 60, 2),
            'over_12h_count' => $over12hCount,
        ];
    }

    public function getConsolidatedDateProperty(): ?string
    {
        $earliest = $this->form->details
            ->pluck('start_date')
            ->filter()
            ->sort()
            ->first();

        return $earliest ? Carbon::parse($earliest)->format('Y-m-d') : null;
    }

    public function getSmartStateProperty(): array
    {
        return OvertimePresenter::smartState($this->form);
    }

    public function render()
    {
        return view('livewire.overtime.detail', [
            'timeline' => $this->timeline,
            'rejectionInfo' => $this->rejectionInfo,
            'detailMetrics' => $this->detailMetrics,
            'consolidatedDate' => $this->consolidatedDate,
            'smartState' => $this->smartState,
            'user' => Auth::user(),
            'canPush' => Auth::user()->can('pushToPayroll', $this->form),
            'canReview' => Auth::user()->can('reviewDetail', $this->form),
        ]);
    }
}
