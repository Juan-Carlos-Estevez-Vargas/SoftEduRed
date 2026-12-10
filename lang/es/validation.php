<?php

declare(strict_types=1);

return [
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña no es correcta.',
    'email' => ':Attribute debe ser un correo válido.',
    'max' => [
        'string' => ':Attribute no puede tener más de :max caracteres.',
    ],
    'min' => [
        'string' => ':Attribute debe tener al menos :min caracteres.',
    ],
    'password' => [
        'letters' => ':Attribute debe tener al menos una letra.',
        'mixed' => ':Attribute debe tener mayúsculas y minúsculas.',
        'numbers' => ':Attribute debe tener al menos un número.',
        'symbols' => ':Attribute debe tener al menos un símbolo.',
        'uncompromised' => 'Esta contraseña apareció en una filtración de datos. Elige otra.',
    ],
    'required' => ':Attribute es obligatorio.',
    'string' => ':Attribute debe ser texto.',

    'attributes' => [
        'login' => 'usuario o correo',
        'password' => 'contraseña',
        'email' => 'correo',
        'token' => 'enlace',
    ],
];
