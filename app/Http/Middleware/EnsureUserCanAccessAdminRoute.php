<?php

namespace App\Http\Middleware;

use App\Support\Admin\AdminAccessMatrix;
use App\Support\Roles\RoleCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserCanAccessAdminRoute
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(403);
        }

        if (in_array((string) $user->role, ['admin', 'super_admin'], true)) {
            return $next($request);
        }

        // Si l'utilisateur n'appartient pas au portail admin (ex: commercial, livreur, expéditeur),
        // on le redirige vers son portail au lieu d'un 403 brutal.
        $portal = RoleCatalog::portal((string) $user->role);
        if ($portal !== 'admin') {
            return redirect()->route('dashboard');
        }

        $routeName = $request->route()?->getName();

        $requiredScopes = AdminAccessMatrix::scopesForRouteName($routeName);

        // Aucun scope requis pour cette route → accès libre à tout utilisateur du portail admin
        if ($requiredScopes === []) {
            return $next($request);
        }

        // ── Accès via scopes OBLIGATOIRES du rôle ────────────────────────
        // Les scopes obligatoires sont définis dans le code (RoleCatalog.php)
        // et accordent TOUJOURS l'accès, indépendamment des valeurs stockées en DB.
        // Cela garantit que chef_stock/magasinier/agent_stock accèdent à leurs
        // pages (scan, stock, caisse…) même si access_scopes en base est vide/obsolète.
        $mandatoryScopes = RoleCatalog::mandatoryScopesForRole((string) $user->role);
        foreach ($requiredScopes as $scope) {
            if (in_array($scope, $mandatoryScopes, true)) {
                return $next($request);
            }
        }

        // ── Accès via scopes choisis pour l'utilisateur ───────────────────
        foreach ($requiredScopes as $scope) {
            if ($user->canAccessAdminScope($scope)) {
                return $next($request);
            }
        }

        abort(403, 'Accès non autorisé pour ce module.');
    }
}