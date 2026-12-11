<?php

declare(strict_types=1);

/*
 * Varios colegios en una sola instalación (ver docs/adr/0004).
 *
 * - single: un solo colegio (instalación local o en el servidor del colegio).
 *   Todas las peticiones son del colegio por defecto, sin importar el dominio.
 * - multi: cada colegio entra por su subdominio de TENANCY_BASE_DOMAIN
 *   (colegio1.softedured.app) o por su propio dominio. Un dominio desconocido da 404.
 */
return [
    'mode' => env('TENANCY_MODE', 'single'),
    'base_domain' => env('TENANCY_BASE_DOMAIN'),
    'default_school' => env('TENANCY_DEFAULT_SCHOOL', 'principal'),
];
