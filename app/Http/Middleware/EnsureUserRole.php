<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Ensure the authenticated user holds one of the allowed roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route($request->is('admin/*') ? 'admin.login' : 'login');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Unauthorized access for your account role.');
        }

        return $next($request);
    }
}
