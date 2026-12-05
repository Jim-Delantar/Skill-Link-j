<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Usage in routes: ->middleware('role:admin') or ->middleware('role:student')
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if ($user && $user->role === $role) {
            return $next($request);
        }

        // An admin who opens a student-only page goes back to the admin panel.
        if ($user && $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Anyone else (for example a student opening /admin) is blocked.
        abort(403, 'This page is for administrators only.');
    }
}
