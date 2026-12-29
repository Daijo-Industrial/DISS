<?php

namespace App\Livewire\Dashboard\Widgets;

use App\Application\Dashboard\DashboardService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class ApprovalQueue extends Component
{
    public ?int $selectedId = null;

    public ?string $selectedType = null;

    public ?string $selectedUrl = null;

    public function openQuickView($id, $type)
    {
        $this->selectedId = (int) $id;
        $this->selectedType = (string) $type;

        $step = $this->approvals->first(function ($item) {
            $approvable = $item->request?->approvable;

            return $approvable
                && (int) $approvable->id === $this->selectedId
                && $approvable->getMorphClass() === $this->selectedType;
        });

        $approvable = $step?->request?->approvable;
        $this->selectedUrl = ($approvable && method_exists($approvable, 'getApprovableShowUrl'))
            ? $approvable->getApprovableShowUrl()
            : null;

        $this->dispatch('open-approval-drawer');
    }

    public function closeQuickView()
    {
        $this->selectedId = null;
        $this->selectedType = null;
        $this->selectedUrl = null;
    }

    #[On('refresh-index')]
    public function refreshApprovals(): void
    {
        unset($this->approvals);
    }

    #[Computed]
    public function approvals()
    {
        return app(DashboardService::class)->getPendingApprovals(auth()->user());
    }

    public function render()
    {
        return view('livewire.dashboard.widgets.approval-queue');
    }
}
