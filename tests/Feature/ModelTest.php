<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\Absence;
use App\Models\Course;
use App\Models\DocumentType;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;

beforeEach(fn () => $this->seed(CatalogSeeder::class));

it('arma el nombre completo sin espacios dobles', function () {
    $user = User::factory()->make([
        'first_name' => 'Ana',
        'second_name' => null,
        'surname' => 'Pérez',
        'second_surname' => 'Gómez',
    ]);

    expect($user->fullName())->toBe('Ana Pérez Gómez');
});

it('solo cuenta los roles activos', function () {
    $user = User::factory()->create();
    $teacher = Role::query()->where('slug', RoleSlug::Teacher->value)->firstOrFail();
    $user->roles()->attach($teacher->id, ['is_active' => false]);

    expect($user->hasRole(RoleSlug::Teacher))->toBeFalse();

    $user->roles()->updateExistingPivot($teacher->id, ['is_active' => true]);
    $user->forgetRoles(); // los roles se leen una vez por petición

    expect($user->hasRole(RoleSlug::Teacher))->toBeTrue()
        ->and($user->hasRole(RoleSlug::Administrator))->toBeFalse();
});

it('no permite dos usuarios con el mismo documento', function () {
    $cc = DocumentType::query()->where('code', 'CC')->firstOrFail();
    User::factory()->create(['document_type_id' => $cc->id, 'document_number' => '123456']);

    User::factory()->create(['document_type_id' => $cc->id, 'document_number' => '123456']);
})->throws(QueryException::class);

it('nunca expone la contraseña al serializar', function () {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token']);
});

it('registra una inasistencia sobre la asignatura de un curso', function () {
    $student = Student::factory()->create();
    $subject = Subject::factory()->create();
    $subject->courses()->attach($student->course_id);
    $courseSubject = $subject->courses()->firstOrFail()->pivot;

    $absence = Absence::query()->create([
        'student_id' => $student->id,
        'course_subject_id' => $courseSubject->id,
        'date' => '2026-12-01',
    ]);

    expect($student->absences)->toHaveCount(1)
        ->and($absence->courseSubject->subject->is($subject))->toBeTrue()
        ->and($absence->is_justified)->toBeFalse();
});

it('no registra la misma inasistencia dos veces el mismo día', function () {
    $student = Student::factory()->create();
    $subject = Subject::factory()->create();
    $subject->courses()->attach($student->course_id);
    $courseSubjectId = $subject->courses()->firstOrFail()->pivot->id;

    $data = ['student_id' => $student->id, 'course_subject_id' => $courseSubjectId, 'date' => '2026-12-01'];
    Absence::query()->create($data);
    Absence::query()->create($data);
})->throws(QueryException::class);

it('relaciona acudiente, estudiantes y curso', function () {
    $student = Student::factory()->create();

    expect($student->attendant->students->first()->is($student))->toBeTrue()
        ->and($student->course)->toBeInstanceOf(Course::class);
});
