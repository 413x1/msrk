<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * FR-AUTH-01, FR-AUTH-04 / BR-05: Google login; same email → accounts are merged.
 */
class GoogleController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::info('Login Google gagal', ['error' => $e->getMessage()]);

            return redirect()->route('login')->with('status', 'Login dengan Google gagal, coba lagi.');
        }

        $email = strtolower((string) $google->getEmail());
        if ($email === '') {
            return redirect()->route('login')->with('status', 'Login dengan Google gagal, coba lagi.');
        }

        $user = User::query()->where('google_id', $google->getId())->first()
            ?? User::query()->where('email', $email)->first();

        if ($user) {
            // Merge: link the Google id to the existing email account.
            $user->forceFill([
                'google_id' => $google->getId(),
                'email_verified_at' => $user->email_verified_at ?? now(), // Google already verified the address
            ])->save();
        } else {
            $user = User::create([
                'name' => $google->getName() ?: $email,
                'email' => $email,
                'google_id' => $google->getId(),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return $user->profileIsComplete() || $user->isAdmin()
            ? redirect()->intended(route('dashboard'))
            : redirect()->route('profile.complete');
    }
}
