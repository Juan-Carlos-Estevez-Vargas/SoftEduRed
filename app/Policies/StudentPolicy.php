<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\RoleSlug;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        return Student::query()->visibleTo($user)->whereKey($student->getKey())->exists();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->hasRole(RoleSlug::Administrator);
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->hasRole(RoleSlug::Administrator);
    }
}
