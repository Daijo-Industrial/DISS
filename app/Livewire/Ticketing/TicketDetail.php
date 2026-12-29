<?php

declare(strict_types=1);

namespace App\Livewire\Ticketing;

use App\Domains\Ticketing\Actions\AddTicketComment;
use App\Domains\Ticketing\Actions\AssignTicketToPIC;
use App\Domains\Ticketing\Entities\Ticket;
use App\Domains\Ticketing\Entities\TicketActivity;
use App\Domains\Ticketing\Entities\TicketCategory;
use App\Domains\Ticketing\Enums\ActivityType;
use App\Domains\Ticketing\Enums\TicketPriority;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class TicketDetail extends Component
{
    use WithFileUploads;

    public Ticket $ticket;

    public string $githubIssueUrlInput = '';

    public string $newComment = '';

    public $attachment = null;

    #[Locked]
    public bool $canManage = false;

    public ?int $customSlaMinutes = null;

    #[On('ticketUpdated')]
    public function onTicketUpdated(): void
    {
        $this->ticket->refresh();
        $this->dispatch('chat-scrolled');
    }

    public function mount(Ticket $ticket): void
    {
        $this->ticket = $ticket;
        $this->canManage = $this->canManageTicket();

        $user = Auth::user();
        $isReporter = $user && (
            ($user->employee && $user->employee->nik === $ticket->reporter_id)
            || ($ticket->reporter_email && $user->email === $ticket->reporter_email)
            || ($user->id === $ticket->assigned_to)
        );

        if (! $isReporter && ! $this->canManage) {
            abort(403);
        }

        $this->githubIssueUrlInput = $ticket->github_issue_url ?? '';
        $this->customSlaMinutes = $this->ticket->getEffectiveSlaMinutes();
    }

    public function assignToMe(AssignTicketToPIC $action): void
    {
        if (! $this->canManageTicket()) {
            abort(403);
        }

        $action->execute($this->ticket, Auth::user(), (int) Auth::id());
        $this->ticket->refresh();
        $this->dispatch('chat-scrolled');
    }

    public function removeAttachment(): void
    {
        $this->attachment = null;
    }

    public function postComment(AddTicketComment $action): void
    {
        $user = Auth::user();
        $isReporter = $user && (
            ($user->employee && $user->employee->nik === $this->ticket->reporter_id)
            || ($this->ticket->reporter_email && $user->email === $this->ticket->reporter_email)
            || ($user->id === $this->ticket->assigned_to)
        );

        if (! $isReporter && ! $this->canManageTicket()) {
            abort(403);
        }

        $this->validate([
            'newComment' => 'nullable|string',
            'attachment' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if (trim($this->newComment) === '' && ! $this->attachment) {
            $this->addError('newComment', __('ticketing.detail.reply_required') !== 'ticketing.detail.reply_required' ? __('ticketing.detail.reply_required') : 'Please enter a reply or attach an image.');

            return;
        }

        $attachmentPath = null;
        if ($this->attachment) {
            $attachmentPath = $this->attachment->store('tickets/attachments', 'public');
        }

        $action->execute($this->ticket, (int) Auth::id(), $this->newComment, $attachmentPath);

        $this->newComment = '';
        $this->attachment = null;
        $this->ticket->refresh();
        $this->dispatch('chat-scrolled');
    }

    public function saveGithubIssueUrl(): void
    {
        if (! $this->canManageTicket()) {
            abort(403);
        }

        $this->validate([
            'githubIssueUrlInput' => [
                'nullable',
                'url',
                'max:255',
                'regex:/^https:\/\/github\.com\/[a-zA-Z0-9_\-\.\/]+$/',
            ],
        ]);

        $this->ticket->github_issue_url = $this->githubIssueUrlInput ?: null;
        $this->ticket->save();

        session()->flash('success', __('ticketing.detail.github_url_updated'));
    }

    public function getGitHubIssueUrl(): string
    {
        if (! $this->canManageTicket()) {
            return '#';
        }

        $repoUrl = config('services.github.repo_url');
        if (! $repoUrl) {
            return '#';
        }

        $categoryName = $this->ticket->category->name ?? '';
        $isFeature = str_contains(strtolower($categoryName), 'feature');

        if ($isFeature) {
            $body = implode("\n", [
                '**Goal**',
                "From DISS Ticket #{$this->ticket->ticket_number}",
                '',
                $this->ticket->description,
                '',
                '**Details / Acceptance criteria**',
                '- [ ] ',
                '',
                '**Context / Reference**',
                $this->ticket->current_url ? "- Route / URL: {$this->ticket->current_url}" : '- Route / URL: ',
            ]);

            $params = [
                'labels' => 'enhancement',
                'title' => '[Feature]: ' . $this->ticket->title,
                'body' => $body,
            ];
        } else {
            $reporter = optional($this->ticket->reporter)->Nama
                ? optional($this->ticket->reporter)->Nama . ' (NIK: ' . $this->ticket->reporter_id . ')'
                : ($this->ticket->reporter_id ?? '');

            $contextLines = [];
            if ($reporter) {
                $contextLines[] = "- Reporter: {$reporter}";
            }
            if ($this->ticket->reporter_email) {
                $contextLines[] = "- Reporter Email: {$this->ticket->reporter_email}";
            }
            if ($this->ticket->device_info) {
                $contextLines[] = "- Device Info: {$this->ticket->device_info}";
            }
            if ($this->ticket->screenshot_path) {
                $contextLines[] = '- Screenshot attached in DISS: ' . asset('storage/' . $this->ticket->screenshot_path);
            }

            $bodyLines = [
                '**What happened?**',
                "From DISS Ticket #{$this->ticket->ticket_number}",
                '',
                $this->ticket->description,
                '',
                '**How to reproduce / URL**',
                '- Route / command: ' . ($this->ticket->current_url ?? ''),
                "- Steps: Refer to DISS Ticket #{$this->ticket->ticket_number}",
                '',
                '**Expected**',
                'Normal error-free behavior.',
            ];

            if (! empty($contextLines)) {
                $bodyLines[] = '';
                $bodyLines[] = '**Logs / Screenshot**';
                array_push($bodyLines, ...$contextLines);
            }

            $params = [
                'labels' => 'bug',
                'title' => '[Bug]: ' . $this->ticket->title,
                'body' => implode("\n", $bodyLines),
            ];
        }

        return rtrim($repoUrl, '/') . '/issues/new?' . http_build_query($params);
    }

    public function canManageTicket(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->hasRole('admin')
            || $user->hasAnyPermission(['ticketing.manage', 'ticketing.admin', 'system.admin']);
    }

    public function updateCategory(int $newCategoryId): void
    {
        if (! $this->canManageTicket()) {
            abort(403);
        }

        $category = TicketCategory::findOrFail($newCategoryId);
        $oldCategory = $this->ticket->category->name ?? 'None';
        $this->ticket->category_id = $category->id;
        $this->ticket->save();

        TicketActivity::create([
            'ticket_id' => $this->ticket->id,
            'user_id' => Auth::id(),
            'type' => ActivityType::STATUS_CHANGE,
            'old_state' => $oldCategory,
            'new_state' => $category->name,
            'reason' => 'Category triaged by IT Support.',
        ]);

        $this->ticket->refresh();
        $this->dispatch('chat-scrolled');
        session()->flash('success', __('ticketing.detail.category_updated', ['category' => $category->name]));
    }

    public function updatePriority(string $newPriority): void
    {
        if (! $this->canManageTicket()) {
            abort(403);
        }

        $priorityEnum = TicketPriority::from($newPriority);
        $oldPriority = $this->ticket->priority->value;
        $this->ticket->priority = $priorityEnum;
        $this->ticket->save();

        TicketActivity::create([
            'ticket_id' => $this->ticket->id,
            'user_id' => Auth::id(),
            'type' => ActivityType::STATUS_CHANGE,
            'old_state' => $oldPriority,
            'new_state' => $priorityEnum->value,
            'reason' => 'Priority triaged by IT Support.',
        ]);

        $this->ticket->refresh();
        $this->dispatch('chat-scrolled');
        session()->flash('success', __('ticketing.detail.priority_updated', ['priority' => $priorityEnum->value]));
    }

    public function updateSlaMinutes(int $slaMinutes): void
    {
        if (! $this->canManageTicket()) {
            abort(403);
        }

        if ($slaMinutes < 1 || $slaMinutes > 43200) {
            $this->addError('customSlaMinutes', __('ticketing.detail.invalid_sla_minutes'));

            return;
        }

        $oldSla = $this->ticket->sla_minutes;
        $this->ticket->sla_minutes = $slaMinutes;
        $this->ticket->save();
        $this->customSlaMinutes = $slaMinutes;

        TicketActivity::create([
            'ticket_id' => $this->ticket->id,
            'user_id' => Auth::id(),
            'type' => ActivityType::STATUS_CHANGE,
            'old_state' => $oldSla ? "{$oldSla} " . __('ticketing.detail.minutes') : __('ticketing.detail.not_set'),
            'new_state' => "{$slaMinutes} " . __('ticketing.detail.minutes'),
            'reason' => 'SLA target adjusted by IT Support.',
        ]);

        $this->ticket->refresh();
        $this->dispatch('chat-scrolled');
        session()->flash('success', __('ticketing.detail.sla_minutes_updated', ['minutes' => $slaMinutes]));
    }

    public function saveSlaMinutes(): void
    {
        if (! $this->canManageTicket()) {
            abort(403);
        }

        $this->validate([
            'customSlaMinutes' => 'required|integer|min:1|max:43200',
        ]);

        $this->updateSlaMinutes((int) $this->customSlaMinutes);
    }

    public function setSlaPreset(int $minutes): void
    {
        $this->updateSlaMinutes($minutes);
    }

    public function reassignToUser(int $userId, AssignTicketToPIC $action): void
    {
        if (! $this->canManageTicket()) {
            abort(403);
        }

        $newAssignee = User::findOrFail($userId);
        $action->execute($this->ticket, $newAssignee, (int) Auth::id());
        $this->ticket->refresh();
        $this->dispatch('chat-scrolled');
        session()->flash('success', __('ticketing.detail.reassigned_success', ['name' => $newAssignee->name]));
    }

    #[Layout('new.layouts.app')]
    public function render(): View
    {
        $itStaff = collect();
        if ($this->canManageTicket()) {
            $itStaff = User::query()
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('is_super_admin', true)
                        ->orWhere(fn ($rq) => $rq->role('admin'))
                        ->orWhere(fn ($sq) => $sq->permission(['ticketing.manage', 'ticketing.admin', 'system.admin']));
                })
                ->orderBy('name')
                ->get();
        }

        return view('livewire.ticketing.ticket-detail', [
            'ticketData' => Ticket::with(['reporter.department', 'assignee', 'category', 'activities.user'])
                ->findOrFail($this->ticket->id),
            'allCategories' => TicketCategory::where('is_active', true)->get(),
            'itStaff' => $itStaff,
            'canManage' => $this->canManageTicket(),
        ]);
    }
}
