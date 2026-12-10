<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleSlug;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo a quien tenga activo alguno de los roles de la ruta.
 * Uso: ->middleware('role:administrador,docente').
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, Response::HTTP_FORBIDDEN);

        foreach ($roles as $role) {
            if ($user->hasRole(RoleSlug::from($role))) {
                return $next($request);
            }
        }

        abort(Response::HTTP_FORBIDDEN);
    }
}
