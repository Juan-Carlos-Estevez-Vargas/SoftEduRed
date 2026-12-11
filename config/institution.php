<?php

declare(strict_types=1);

/*
 * Valores iniciales de la institución. Se cambian desde la app en
 * Administración → Institución; estas variables solo sirven para la primera
 * instalación o para instalaciones automatizadas.
 */
return [
    'name' => env('LEGAL_CONTROLLER_NAME', 'Institución Educativa'),
    'nit' => env('LEGAL_CONTROLLER_ID'),
    'email' => env('LEGAL_CONTROLLER_EMAIL', 'privacidad@example.com'),
    'address' => env('LEGAL_CONTROLLER_ADDRESS'),
    'phone' => env('LEGAL_CONTROLLER_PHONE'),
    'city' => env('INSTITUTION_CITY'),

    // Dónde se guarda el escudo. "local" sirve para un solo servidor; con
    // varios servidores detrás de un balanceador usa "s3" (S3, R2, MinIO...).
    'disk' => env('INSTITUTION_DISK', 'local'),

    // Escala de notas: en Colombia cada institución la define en su SIEE (Decreto 1290 de 2009).
    'grade_min' => 0.0,
    'grade_max' => 5.0,
    'grade_passing' => 3.0,
];
