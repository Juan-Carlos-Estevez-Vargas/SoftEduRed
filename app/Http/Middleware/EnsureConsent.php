<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Antes de usar la app, cada persona acepta la versión vigente de la política
 * de datos y de los términos (Ley 1581 de 2012, art. 9: autorización previa).
 */
class EnsureConsent
{
    /** Rutas que se pueden usar sin haber aceptado. */
    private const ALLOWED = ['consent.create', 'consent.store', 'logout', 'legal.privacy', 'legal.terms', 'institution.logo'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User
            && ! $request->routeIs(...self::ALLOWED)
            && $user->pendingConsents() !== []) {
            return redirect()->route('consent.create');
        }

        return $next($request);
    }
}
