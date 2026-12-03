<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isCustomer = collect($request->user()?->getRoleNames() ?? [])
            ->contains(fn (string $role): bool => strtolower($role) === 'customer');

        abort_unless($request->user() && $isCustomer, 403, 'Customer access only.');

        return $next($request);
    }
}
