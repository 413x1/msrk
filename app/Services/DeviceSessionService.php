<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Max 3 active devices per account; the 4th login ends the oldest session (BR-04).
 */
class DeviceSessionService
{
    public const MAX_DEVICES = 3;

    public function register(User $user, Request $request): UserDevice
    {
        $sessionId = $request->session()->getId();

        $device = UserDevice::updateOrCreate(
            ['user_id' => $user->id, 'session_id' => $sessionId],
            [
                'device_label' => $this->label((string) $request->userAgent()),
                'ip' => (string) $request->ip(),
                'last_active_at' => now(),
            ],
        );

        $stale = UserDevice::query()
            ->where('user_id', $user->id)
            ->orderByDesc('last_active_at')->orderByDesc('id')
            ->skip((int) config('msrk.max_devices', self::MAX_DEVICES))
            ->take(100)
            ->get();

        foreach ($stale as $old) {
            $this->terminate($old);
        }

        return $device;
    }

    public function terminate(UserDevice $device): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('id', $device->session_id)->delete();
        }
        $device->delete();
    }

    public function isRegistered(User $user, string $sessionId): bool
    {
        return UserDevice::query()->where('user_id', $user->id)->where('session_id', $sessionId)->exists();
    }

    public function touch(User $user, string $sessionId): void
    {
        UserDevice::query()
            ->where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->where('last_active_at', '<', now()->subMinute())
            ->update(['last_active_at' => now()]);
    }

    public function forget(User $user, string $sessionId): void
    {
        UserDevice::query()->where('user_id', $user->id)->where('session_id', $sessionId)->delete();
    }

    public function label(string $userAgent): string
    {
        $os = match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Perangkat lain',
        };
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        return "$browser di $os";
    }
}
