<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Tenancy\CurrentSchool;
use App\Support\Tenancy\SchoolResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fija el colegio de la petición antes que todo lo demás (sesión, usuario,
 * límites). Si el dominio no es de ningún colegio activo, responde 404.
 */
class ResolveSchool
{
    public function __construct(
        private readonly SchoolResolver $resolver,
        private readonly CurrentSchool $current,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $school = $this->resolver->forHost($request->getHost());
        abort_if($school === null || ! $school->is_active, 404);

        $this->current->set($school);

        return $next($request);
    }
}
