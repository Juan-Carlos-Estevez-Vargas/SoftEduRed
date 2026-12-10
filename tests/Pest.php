<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\CourseSubject;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/** Da un rol a la persona y la devuelve, para encadenar en las pruebas. */
function grant(User $user, RoleSlug $role): User
{
    $user->roles()->attach(Role::query()->where('slug', $role->value)->firstOrFail());

    return $user;
}

/**
 * Arma una asignatura dictada en el curso de un estudiante, con su docente.
 *
 * @return array{teacher: User, courseSubject: CourseSubject, student: Student}
 */
function teaching(): array
{
    $student = Student::factory()->create();
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['teacher_id' => $teacher->id]);
    $subject->courses()->attach($student->course_id);

    return [
        'teacher' => grant($teacher->user, RoleSlug::Teacher),
        'courseSubject' => CourseSubject::query()->where('subject_id', $subject->id)->firstOrFail(),
        'student' => $student,
    ];
}
