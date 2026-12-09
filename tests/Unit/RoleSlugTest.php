<?php

declare(strict_types=1);

use App\Enums\RoleSlug;

it('da un nombre legible a cada rol', function (RoleSlug $role, string $label) {
    expect($role->label())->toBe($label);
})->with([
    [RoleSlug::Administrator, 'Administrador'],
    [RoleSlug::Teacher, 'Docente'],
    [RoleSlug::Attendant, 'Acudiente'],
    [RoleSlug::Student, 'Estudiante'],
]);
