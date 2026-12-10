<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\Absence;
use App\Models\AcademicPeriod;
use App\Models\Grade;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    ['teacher' => $this->teacher, 'courseSubject' => $this->courseSubject, 'student' => $this->student] = teaching();
});

it('muestra al docente solo sus asignaturas', function () {
    ['courseSubject' => $other] = teaching();

    $this->actingAs($this->teacher)->get(route('attendance.index'))
        ->assertOk()
        ->assertSee($this->courseSubject->label())
        ->assertDontSee($other->label());

    $this->actingAs($this->teacher)->get(route('attendance.edit', $other))->assertForbidden();
    $this->actingAs($this->teacher)->get(route('grades.edit', $other))->assertForbidden();
});

it('no deja entrar a acudientes ni estudiantes a asistencia o notas', function () {
    $attendant = grant($this->student->attendant->user, RoleSlug::Attendant);

    $this->actingAs($attendant)->get(route('attendance.index'))->assertForbidden();
    $this->actingAs($attendant)->get(route('grades.index'))->assertForbidden();
});

it('guarda y corrige la asistencia de una fecha', function () {
    $classmate = Student::factory()->create(['course_id' => $this->student->course_id]);
    $date = today()->toDateString();

    $this->actingAs($this->teacher)->get(route('attendance.edit', [$this->courseSubject, 'fecha' => $date]))
        ->assertOk()->assertSee($classmate->user->fullName());

    $this->actingAs($this->teacher)
        ->put(route('attendance.update', $this->courseSubject), [
            'date' => $date, 'absent' => [$this->student->id, $classmate->id], 'justified' => [$classmate->id],
        ])
        ->assertRedirect();

    expect(Absence::query()->count())->toBe(2)
        ->and(Absence::query()->where('student_id', $classmate->id)->value('is_justified'))->toBeTruthy();

    $this->actingAs($this->teacher)
        ->put(route('attendance.update', $this->courseSubject), ['date' => $date, 'absent' => [$this->student->id]])
        ->assertRedirect();

    expect(Absence::query()->pluck('student_id')->all())->toBe([$this->student->id]);
});

it('ignora estudiantes de otros cursos y fechas futuras en la asistencia', function () {
    $outsider = Student::factory()->create();

    $this->actingAs($this->teacher)
        ->put(route('attendance.update', $this->courseSubject), ['date' => today()->toDateString(), 'absent' => [$outsider->id]])
        ->assertRedirect();
    expect(Absence::query()->count())->toBe(0);

    $this->actingAs($this->teacher)
        ->put(route('attendance.update', $this->courseSubject), ['date' => today()->addDay()->toDateString(), 'absent' => [$this->student->id]])
        ->assertSessionHasErrors('date');
});

it('guarda notas de 0,0 a 5,0 con un decimal en un periodo abierto', function () {
    $period = AcademicPeriod::factory()->create(['is_open' => true]);
    $outsider = Student::factory()->create();

    $this->actingAs($this->teacher)->get(route('grades.edit', $this->courseSubject))->assertOk();

    $this->actingAs($this->teacher)
        ->put(route('grades.update', [$this->courseSubject, $period]), [
            'scores' => [$this->student->id => '3.5', $outsider->id => '5'],
            'observations' => [$this->student->id => 'Mejoró'],
        ])
        ->assertRedirect();

    $grade = Grade::query()->sole();
    expect($grade->student_id)->toBe($this->student->id)
        ->and($grade->score)->toBe(3.5)
        ->and($grade->passed())->toBeTrue()
        ->and($grade->observation)->toBe('Mejoró');
});

it('rechaza notas fuera de rango o con más de un decimal', function (string $score) {
    $period = AcademicPeriod::factory()->create(['is_open' => true]);

    $this->actingAs($this->teacher)
        ->put(route('grades.update', [$this->courseSubject, $period]), ['scores' => [$this->student->id => $score]])
        ->assertSessionHasErrors("scores.{$this->student->id}");

    expect(Grade::query()->count())->toBe(0);
})->with(['5.1', '-1', '3.25', 'diez']);

it('no cambia notas de un periodo cerrado', function () {
    $period = AcademicPeriod::factory()->create(['is_open' => false]);

    $this->actingAs($this->teacher)
        ->put(route('grades.update', [$this->courseSubject, $period]), ['scores' => [$this->student->id => '4.0']])
        ->assertSessionHasErrors('period');

    expect(Grade::query()->count())->toBe(0);
});

it('deja ver la ficha y el boletín solo a quien puede ver al estudiante', function () {
    $period = AcademicPeriod::factory()->create();
    Grade::query()->create([
        'student_id' => $this->student->id,
        'course_subject_id' => $this->courseSubject->id,
        'academic_period_id' => $period->id,
        'score' => 2.5,
    ]);
    $attendant = grant($this->student->attendant->user, RoleSlug::Attendant);
    $stranger = grant(Student::factory()->create()->attendant->user, RoleSlug::Attendant);

    $this->actingAs($attendant)->get(route('students.show', $this->student))
        ->assertOk()->assertSee($period->label());
    $this->actingAs($attendant)->get(route('students.report', [$this->student, 'periodo' => $period->id]))
        ->assertOk()->assertSee('2,5');

    $this->actingAs($stranger)->get(route('students.show', $this->student))->assertForbidden();
    $this->actingAs($stranger)->get(route('students.report', $this->student))->assertForbidden();
    $this->actingAs(grant(User::factory()->create(), RoleSlug::Student))
        ->get(route('students.show', $this->student))->assertForbidden();
});
