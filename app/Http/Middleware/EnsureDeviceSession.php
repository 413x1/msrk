<?php

namespace App\Http\Middleware;

use App\Services\DeviceSessionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * BR-04: registers the device after login, and logs out sessions that were ended
 * because the account signed in on a 4th device.
 */
class EnsureDeviceSession
{
    public const PENDING_KEY = 'device.pending';

    public function __construct(private DeviceSessionService $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! $request->hasSession() || ! config('msrk.enforce_devices')) {
            return $next($request);
        }

        $sessionId = $request->session()->getId();

        // A session with no device rows yet (e.g. right after deploy) is registered as well.
        if ($request->session()->pull(self::PENDING_KEY) || ! $user->devices()->exists()) {
            $this->devices->register($user, $request);
        } elseif (! $this->devices->isRegistered($user, $sessionId)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Sesi berakhir karena akun masuk di perangkat lain.';
            if ($request->header('X-Inertia') || ! $request->expectsJson()) {
                return redirect()->route('login')->with('status', $message);
            }
            abort(401, $message);
        } else {
            $this->devices->touch($user, $sessionId);
        }

        return $next($request);
    }
}
