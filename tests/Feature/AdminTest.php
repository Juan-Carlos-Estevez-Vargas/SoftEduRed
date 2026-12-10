<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Relationship;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    $this->admin = grant(User::factory()->create(), RoleSlug::Administrator);
});

it('deja la administración solo al rol administrador', function () {
    $teacher = grant(User::factory()->create(), RoleSlug::Teacher);

    $this->actingAs($teacher)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($teacher)->get(route('admin.catalogs.index', 'cursos'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk();
});

it('crea, edita y borra un curso del catálogo y lo deja en la auditoría', function () {
    $this->actingAs($this->admin)->get(route('admin.catalogs.index', 'cursos'))->assertOk();
    $this->actingAs($this->admin)->get(route('admin.catalogs.create', 'cursos'))->assertOk();

    $this->actingAs($this->admin)
        ->post(route('admin.catalogs.store', 'cursos'), ['name' => '601', 'is_active' => '1'])
        ->assertRedirect(route('admin.catalogs.index', 'cursos'));
    $course = Course::query()->where('name', '601')->firstOrFail();

    $this->actingAs($this->admin)
        ->put(route('admin.catalogs.update', ['cursos', $course->id]), ['name' => '602'])
        ->assertRedirect();
    expect($course->fresh()->name)->toBe('602')->and($course->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)->delete(route('admin.catalogs.destroy', ['cursos', $course->id]))->assertRedirect();
    expect(Course::query()->find($course->id))->toBeNull()
        ->and(AuditLog::query()->where('action', 'like', 'admin.catalog.%')->count())->toBe(3);
});

it('responde 404 a un catálogo que no existe', function () {
    $this->actingAs($this->admin)->get('/admin/catalogos/roles')->assertNotFound();
});

it('valida los campos del catálogo', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.catalogs.store', 'periodos'), [
            'name' => 'Primero', 'year' => 2026, 'starts_on' => '2026-05-01', 'ends_on' => '2026-02-01',
        ])
        ->assertSessionHasErrors('ends_on');
});

it('no borra un periodo que ya tiene notas', function () {
    ['courseSubject' => $courseSubject, 'student' => $student] = teaching();
    $grade = Grade::query()->create([
        'student_id' => $student->id,
        'course_subject_id' => $courseSubject->id,
        'academic_period_id' => AcademicPeriod::factory()->create()->id,
        'score' => 4.0,
    ]);

    $this->actingAs($this->admin)
        ->from(route('admin.catalogs.index', 'periodos'))
        ->delete(route('admin.catalogs.destroy', ['periodos', $grade->academic_period_id]))
        ->assertSessionHasErrors('catalog');

    expect(AcademicPeriod::query()->find($grade->academic_period_id))->not->toBeNull();
});

it('crea una asignatura con su docente y sus cursos', function () {
    $teacher = Teacher::factory()->create();
    $courses = Course::factory()->count(2)->create();

    $this->actingAs($this->admin)
        ->post(route('admin.subjects.store'), [
            'name' => 'Química', 'teacher_id' => $teacher->id, 'courses' => $courses->pluck('id')->all(), 'is_active' => '1',
        ])
        ->assertRedirect(route('admin.subjects.index'));

    $subject = Subject::query()->where('name', 'Química')->firstOrFail();
    expect($subject->teacher_id)->toBe($teacher->id)
        ->and($subject->courses()->pluck('courses.id')->sort()->values()->all())->toBe($courses->pluck('id')->sort()->values()->all());

    $this->actingAs($this->admin)
        ->put(route('admin.subjects.update', $subject), ['name' => 'Química', 'courses' => [$courses[0]->id]])
        ->assertRedirect();
    expect($subject->courses()->count())->toBe(1);
});

it('crea un estudiante sin contraseña conocida y le manda el enlace para crearla', function () {
    Notification::fake();
    $attendant = Student::factory()->create()->attendant;

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'role' => RoleSlug::Student->value,
            'document_type_id' => $this->admin->document_type_id,
            'document_number' => '1098765432',
            'first_name' => 'Ana',
            'surname' => 'Rojas',
            'username' => 'ana.rojas',
            'email' => 'ana@example.com',
            'attendant_id' => $attendant->id,
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::query()->where('username', 'ana.rojas')->firstOrFail();
    expect($user->hasRole(RoleSlug::Student))->toBeTrue()
        ->and($user->student?->attendant_id)->toBe($attendant->id)
        ->and(AuditLog::query()->where('action', 'admin.user.created')->exists())->toBeTrue();
    Notification::assertSentTo($user, ResetPassword::class);
});

it('pide el parentesco al crear un acudiente', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'role' => RoleSlug::Attendant->value,
            'document_type_id' => $this->admin->document_type_id,
            'document_number' => '555',
            'first_name' => 'Luis',
            'surname' => 'Gómez',
            'username' => 'luis',
            'email' => 'luis@example.com',
        ])
        ->assertSessionHasErrors('relationship_id');

    expect(Relationship::query()->count())->toBeGreaterThan(0);
});

it('no deja que el administrador se desactive ni se borre a sí mismo', function () {
    $data = $this->admin->only(['document_type_id', 'document_number', 'first_name', 'surname', 'username', 'email']);

    $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), $data)->assertSessionHasErrors('is_active');
    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('user');

    expect($this->admin->fresh()?->is_active)->toBeTrue();
});

it('busca usuarios por nombre y filtra por rol', function () {
    $teacher = grant(User::factory()->create(['first_name' => 'Zacarías']), RoleSlug::Teacher);

    $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'Zacar']))
        ->assertOk()->assertSee('Zacarías')->assertDontSee($this->admin->surname);
    $this->actingAs($this->admin)->get(route('admin.users.index', ['rol' => 'docente']))
        ->assertOk()->assertSee($teacher->surname);
});
