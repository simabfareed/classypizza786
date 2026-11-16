<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanAccessAdmin
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $user->canAccessAdmin() || ($role === 'admin' && ! $user->isAdmin())) {
            abort(403, 'You do not have access to this area.');
        }

        return $next($request);
    }
}
