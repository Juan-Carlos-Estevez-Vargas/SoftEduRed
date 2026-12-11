<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Institution;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sirve el escudo de la institución desde el almacenamiento privado. */
class InstitutionLogoController extends Controller
{
    public function __invoke(Institution $institution): StreamedResponse
    {
        $path = $institution->logoPath() ?? abort(404);

        return $institution->disk()->response($path, 'logo', [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
