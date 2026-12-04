<?php

namespace App\Http\Middleware;

use App\Support\Roles\RoleCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasAnyRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(403);
        }

        if ($roles === []) {
            return $next($request);
        }

        foreach ($roles as $role) {
            if (str_starts_with($role, 'portal:')) {
                $portal = substr($role, strlen('portal:'));

                if ($portal !== '' && RoleCatalog::isPortalRole((string) $user->role, $portal)) {
                    return $next($request);
                }

                continue;
            }

            if (in_array((string) $user->role, $roles, true)) {
                return $next($request);
            }
        }

        // Rediriger vers le bon portail plutôt qu'un 403 muet
        return redirect()->route('dashboard');
    }
}
