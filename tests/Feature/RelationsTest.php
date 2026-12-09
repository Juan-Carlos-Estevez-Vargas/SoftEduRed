<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\Absence;
use App\Models\Gender;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Database\Seeders\CatalogSeeder;

beforeEach(fn () => $this->seed(CatalogSeeder::class));

it('da un nombre legible a cada rol', function (RoleSlug $role, string $label) {
    expect($role->label())->toBe($label);
})->with([
    [RoleSlug::Administrator, 'Administrador'],
    [RoleSlug::Teacher, 'Docente'],
    [RoleSlug::Attendant, 'Acudiente'],
    [RoleSlug::Student, 'Estudiante'],
]);

it('enlaza cada pieza del modelo académico en ambos sentidos', function () {
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['teacher_id' => $teacher->id]);
    $student = Student::factory()->create();
    $student->user->update(['gender_id' => Gender::query()->firstOrFail()->id]);
    $subject->courses()->attach($student->course_id);
    $courseSubject = $student->course->subjects()->firstOrFail()->pivot;

    $absence = Absence::query()->create([
        'student_id' => $student->id,
        'course_subject_id' => $courseSubject->id,
        'date' => '2026-12-02',
        'recorded_by' => $teacher->user_id,
    ]);
    $role = Role::query()->where('slug', RoleSlug::Student->value)->firstOrFail();
    $student->user->roles()->attach($role);

    expect($teacher->subjects->first()->is($subject))->toBeTrue()
        ->and($teacher->user->teacher->is($teacher))->toBeTrue()
        ->and($subject->teacher->is($teacher))->toBeTrue()
        ->and($student->course->students->first()->is($student))->toBeTrue()
        ->and($student->user->student->is($student))->toBeTrue()
        ->and($student->user->documentType->users->contains($student->user))->toBeTrue()
        ->and($student->user->fresh()->gender)->toBeInstanceOf(Gender::class)
        ->and($student->attendant->relationship)->toBeInstanceOf(Relationship::class)
        ->and($student->attendant->user->attendant->is($student->attendant))->toBeTrue()
        ->and($courseSubject->course->is($student->course))->toBeTrue()
        ->and($courseSubject->absences->first()->is($absence))->toBeTrue()
        ->and($absence->student->is($student))->toBeTrue()
        ->and($absence->recorder->is($teacher->user))->toBeTrue()
        ->and($role->users->first()->is($student->user))->toBeTrue();
});
