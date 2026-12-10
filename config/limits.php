<?php

declare(strict_types=1);

/*
 * Límites de peticiones (OWASP API4: consumo sin restricción). El ingreso y la
 * recuperación tienen además su propio límite por cuenta (LoginRequest) y por
 * IP (limitador "auth").
 */
return [
    'app_per_minute' => (int) env('RATE_LIMIT_APP', 240),
    'writes_per_minute' => (int) env('RATE_LIMIT_WRITES', 60),
    'exports_per_minute' => (int) env('RATE_LIMIT_EXPORTS', 5),
];
