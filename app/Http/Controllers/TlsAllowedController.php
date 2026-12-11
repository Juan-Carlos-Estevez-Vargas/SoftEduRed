<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Tenancy\CurrentSchool;
use App\Support\Tenancy\SchoolResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Responde a Caddy si un dominio es de un colegio activo, para que solo saque
 * certificados de HTTPS para esos dominios y no para cualquiera que apunte al servidor.
 */
class TlsAllowedController extends Controller
{
    public function __invoke(Request $request, SchoolResolver $resolver): Response
    {
        // Con un solo colegio el dominio es fijo y no se usa TLS bajo demanda.
        if (CurrentSchool::isSingle()) {
            return response('', 404);
        }

        $domain = $request->query('domain');
        $school = is_string($domain) && $domain !== '' ? $resolver->forHost($domain) : null;

        return response('', $school !== null && $school->is_active ? 200 : 404);
    }
}
