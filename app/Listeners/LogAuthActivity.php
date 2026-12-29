<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;

class LogAuthActivity
{
    public function handle(object $event): void
    {
        $request = app()->bound('request') ? request() : null;
        $ip = $request?->ip();
        $userAgent = $request?->userAgent();

        if ($event instanceof Login) {
            activity('security')
                ->event('login')
                ->causedBy($event->user)
                ->performedOn($event->user)
                ->withProperties([
                    'ip' => $ip,
                    'guard' => $event->guard,
                    'remember' => $event->remember,
                    'user_agent' => $userAgent,
                ])
                ->log('User logged in');
        } elseif ($event instanceof Logout) {
            if (! $event->user) {
                return;
            }

            activity('security')
                ->event('logout')
                ->causedBy($event->user)
                ->performedOn($event->user)
                ->withProperties([
                    'ip' => $ip,
                    'guard' => $event->guard,
                ])
                ->log('User logged out');
        } elseif ($event instanceof Failed) {
            $email = $event->credentials['email'] ?? null;

            activity('security')
                ->event('login_failed')
                ->withProperties([
                    'email' => $email,
                    'ip' => $ip,
                    'guard' => $event->guard,
                    'user_agent' => $userAgent,
                ])
                ->log('Failed login attempt' . ($email ? " for {$email}" : ''));
        } elseif ($event instanceof PasswordReset) {
            activity('security')
                ->event('password_reset')
                ->causedBy($event->user)
                ->performedOn($event->user)
                ->withProperties([
                    'ip' => $ip,
                ])
                ->log('User reset password');
        }
    }
}
