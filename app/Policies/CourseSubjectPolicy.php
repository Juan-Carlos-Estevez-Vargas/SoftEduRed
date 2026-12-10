<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\CourseSubject;
use App\Models\User;

/** Registrar asistencia y notas: la administración o el docente de la asignatura. */
class CourseSubjectPolicy
{
    public function manage(User $user, CourseSubject $courseSubject): bool
    {
        if ($user->hasRole(RoleSlug::Administrator)) {
            return true;
        }

        return $user->hasRole(RoleSlug::Teacher)
            && $courseSubject->subject?->teacher?->user_id === $user->id;
    }
}
