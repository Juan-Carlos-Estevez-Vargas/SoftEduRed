<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Roles del sistema. Un mismo usuario puede tener varios (por ejemplo,
 * administrador y docente). Reemplaza los textos mezclados del sistema
 * anterior (ADMIN/ADMINISTRADOR, TEACHER/DOCENTE, ATTENDANT/ACUDIENTE).
 */
enum RoleSlug: string
{
    case Administrator = 'administrador';
    case Teacher = 'docente';
    case Attendant = 'acudiente';
    case Student = 'estudiante';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrador',
            self::Teacher => 'Docente',
            self::Attendant => 'Acudiente',
            self::Student => 'Estudiante',
        };
    }
}
