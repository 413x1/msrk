<?php

namespace App\Listeners;

use App\Http\Middleware\EnsureDeviceSession;
use App\Models\User;
use App\Services\DeviceSessionService;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * The session id changes right after login, so the device is registered by
 * EnsureDeviceSession on the next request using this flag.
 */
class TrackDeviceSession
{
    public function __construct(private DeviceSessionService $devices) {}

    public function handleLogin(Login $event): void
    {
        if (request()->hasSession()) {
            request()->session()->put(EnsureDeviceSession::PENDING_KEY, true);
        }
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User && request()->hasSession()) {
            $this->devices->forget($event->user, request()->session()->getId());
        }
    }
}
