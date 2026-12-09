<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Teacher area: teachers and the admin. */
class EnsureTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canAuthor(), 403, 'Halaman ini hanya untuk guru.');

        return $next($request);
    }
}
