<?php

namespace App\Providers;

use App\Application\PurchaseOrder\Listeners\HandlePurchaseOrderApprovalNotifications;
use App\Application\PurchaseRequest\Listeners\HandlePurchaseRequestApprovalNotifications;
use App\Domains\Ticketing\Events\TicketAssigned;
use App\Domains\Ticketing\Events\TicketCommentAdded;
use App\Domains\Ticketing\Events\TicketCreated;
use App\Domains\Ticketing\Events\TicketResolved;
use App\Events\ApprovalCompleted;
use App\Listeners\BroadcastNotificationPushed;
use App\Listeners\LogAuthActivity;
use App\Listeners\SendNewTicketNotification;
use App\Listeners\SendTicketAssignedNotification;
use App\Listeners\SendTicketCommentNotification;
use App\Listeners\SendTicketResolvedNotification;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Notifications\Events\NotificationSent;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [SendEmailVerificationNotification::class],
        Login::class => [LogAuthActivity::class],
        Logout::class => [LogAuthActivity::class],
        Failed::class => [LogAuthActivity::class],
        PasswordReset::class => [LogAuthActivity::class],
        NotificationSent::class => [BroadcastNotificationPushed::class],
        ApprovalCompleted::class => [
            HandlePurchaseRequestApprovalNotifications::class,
            HandlePurchaseOrderApprovalNotifications::class,
        ],
        TicketCreated::class => [
            SendNewTicketNotification::class,
        ],
        TicketAssigned::class => [
            SendTicketAssignedNotification::class,
        ],
        TicketResolved::class => [
            SendTicketResolvedNotification::class,
        ],
        TicketCommentAdded::class => [
            SendTicketCommentNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
