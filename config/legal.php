<?php

declare(strict_types=1);

/*
 * Datos del responsable del tratamiento (Ley 1581 de 2012) y versiones de los
 * textos legales. Cuando cambie la política o los términos, sube la versión:
 * cada persona tendrá que aceptarlos de nuevo al entrar.
 */
return [
    'privacy_version' => '2026-12-10',
    'terms_version' => '2026-12-10',

    'controller' => [
        'name' => env('LEGAL_CONTROLLER_NAME', 'La institución educativa'),
        'id' => env('LEGAL_CONTROLLER_ID'),
        'email' => env('LEGAL_CONTROLLER_EMAIL', 'privacidad@example.com'),
        'address' => env('LEGAL_CONTROLLER_ADDRESS'),
        'phone' => env('LEGAL_CONTROLLER_PHONE'),
    ],
];
