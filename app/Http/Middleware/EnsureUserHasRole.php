<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Simple role gate used on route groups, e.g. ->middleware('role:admin').
 * We use a plain role column + this middleware instead of a full
 * permissions package because the system only has two roles (admin,
 * member) - anything heavier would be unnecessary complexity for a
 * student project.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'You do not have permission to access this page.');
        }

        return $next($request);
    }
}
