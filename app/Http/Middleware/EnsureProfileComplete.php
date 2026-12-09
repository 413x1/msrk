<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Google sign-ups complete their profile (WA, gender, birth date, username) first. */
class EnsureProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->isAdmin() && ! $user->profileIsComplete()) {
            return redirect()->route('profile.complete');
        }

        return $next($request);
    }
}
