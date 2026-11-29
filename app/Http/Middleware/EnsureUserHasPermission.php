<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Redirect web requests, or reject JSON requests, when the user lacks the required permissions.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        foreach ($permissions as $permission) {
            if (! $request->user()?->can($permission)) {
                return $this->deny($request);
            }
        }

        return $next($request);
    }

    /**
     * Build the response for a request that lacks a required permission.
     */
    private function deny(Request $request): Response
    {
        if ($request->expectsJson()) {
            abort(Response::HTTP_FORBIDDEN, 'This action is unauthorized.');
        }

        return redirect()
            ->route('home')
            ->with('warning', 'You do not have access to that page.');
    }
}
