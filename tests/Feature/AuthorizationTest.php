<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    Route::middleware(['web', 'auth', 'role:administrador'])->get('/_prueba/admin', fn () => 'ok');
});

function grant(User $user, RoleSlug $role): User
{
    $user->roles()->attach(Role::query()->where('slug', $role->value)->firstOrFail());

    return $user;
}

it('deja pasar a la ruta solo a quien tiene el rol', function () {
    $this->actingAs(grant(User::factory()->create(), RoleSlug::Teacher))->get('/_prueba/admin')->assertForbidden();
    $this->actingAs(grant(User::factory()->create(), RoleSlug::Administrator))->get('/_prueba/admin')->assertOk();
});

it('muestra a cada acudiente solo sus estudiantes', function () {
    $mine = Student::factory()->create();
    $other = Student::factory()->create();
    $attendant = grant($mine->attendant->user, RoleSlug::Attendant);

    expect(Student::query()->visibleTo($attendant)->pluck('id')->all())->toBe([$mine->id])
        ->and($attendant->can('view', $mine))->toBeTrue()
        ->and($attendant->can('view', $other))->toBeFalse()
        ->and($attendant->can('update', $mine))->toBeFalse();

    $this->actingAs($attendant)->get(route('panel'))
        ->assertOk()
        ->assertSee($mine->user->fullName())
        ->assertDontSee($other->user->fullName());
});

it('muestra a cada docente solo los estudiantes de los cursos donde dicta', function () {
    $inCourse = Student::factory()->create();
    $elsewhere = Student::factory()->create();
    $teacher = Teacher::factory()->create();
    Subject::factory()->create(['teacher_id' => $teacher->id])->courses()->attach($inCourse->course_id);
    $user = grant($teacher->user, RoleSlug::Teacher);

    expect(Student::query()->visibleTo($user)->pluck('id')->all())->toBe([$inCourse->id])
        ->and($user->can('view', $elsewhere))->toBeFalse();
});

it('deja que un estudiante se vea solo a sí mismo', function () {
    $me = Student::factory()->create();
    $classmate = Student::factory()->create(['course_id' => $me->course_id]);
    $user = grant($me->user, RoleSlug::Student);

    expect($user->can('view', $me))->toBeTrue()
        ->and($user->can('view', $classmate))->toBeFalse();
});

it('deja que la administración vea y edite a todos', function () {
    Student::factory()->count(3)->create();
    $admin = grant(User::factory()->create(), RoleSlug::Administrator);

    expect(Student::query()->visibleTo($admin)->count())->toBe(3)
        ->and($admin->can('update', Student::query()->firstOrFail()))->toBeTrue()
        ->and($admin->can('delete', Student::query()->firstOrFail()))->toBeTrue();
});
