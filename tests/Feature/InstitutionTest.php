<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\Grade;
use App\Models\User;
use App\Support\Institution;
use App\Support\Tenancy\CurrentSchool;
use Database\Seeders\CatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    $this->admin = grant(User::factory()->create(), RoleSlug::Administrator);
    $this->valid = [
        'name' => 'Colegio San José', 'nit' => '900123456-7', 'email' => 'datos@sanjose.test',
        'city' => 'Bucaramanga', 'grade_min' => '1', 'grade_max' => '10', 'grade_passing' => '6',
    ];
});

it('deja la configuración solo a la administración', function () {
    $this->actingAs(grant(User::factory()->create(), RoleSlug::Teacher))
        ->get(route('admin.settings.edit'))->assertForbidden();
});

it('guarda los datos de la institución y los muestra en la política y el pie', function () {
    $this->actingAs($this->admin)->get(route('admin.settings.edit'))->assertOk();
    $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->valid)
        ->assertRedirect(route('admin.settings.edit'));

    app()->forgetScopedInstances();
    expect(app(Institution::class)->name())->toBe('Colegio San José')
        ->and(app(Institution::class)->gradeMax())->toBe(10.0)
        ->and(AuditLog::query()->where('action', 'admin.settings.updated')->exists())->toBeTrue();

    $this->get(route('legal.privacy'))->assertSee('Colegio San José')->assertSee('900123456-7')->assertSee('datos@sanjose.test');
});

it('usa la escala configurada para validar y aprobar notas', function () {
    app(Institution::class)->save(['grade_min' => 1, 'grade_max' => 10, 'grade_passing' => 6]);
    ['teacher' => $teacher, 'courseSubject' => $cs, 'student' => $student] = teaching();
    $period = AcademicPeriod::factory()->create(['is_open' => true]);

    $this->actingAs($teacher)->put(route('grades.update', [$cs, $period]), ['scores' => [$student->id => '9.5']])
        ->assertSessionHasNoErrors();
    expect(Grade::query()->sole()->passed())->toBeTrue();

    $this->actingAs($teacher)->put(route('grades.update', [$cs, $period]), ['scores' => [$student->id => '5.5']]);
    expect(Grade::query()->sole()->passed())->toBeFalse();

    $this->actingAs($teacher)->put(route('grades.update', [$cs, $period]), ['scores' => [$student->id => '10.5']])
        ->assertSessionHasErrors("scores.{$student->id}");
});

it('no deja cambiar la escala cuando ya hay notas', function () {
    ['courseSubject' => $cs, 'student' => $student] = teaching();
    Grade::query()->create([
        'student_id' => $student->id, 'course_subject_id' => $cs->id,
        'academic_period_id' => AcademicPeriod::factory()->create()->id, 'score' => 4.0,
    ]);

    $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->valid)
        ->assertSessionHasErrors('grade_min');

    $same = [...$this->valid, 'grade_min' => '0', 'grade_max' => '5', 'grade_passing' => '3'];
    $this->actingAs($this->admin)->put(route('admin.settings.update'), $same)->assertSessionHasNoErrors();
});

it('valida que la nota para aprobar esté dentro de la escala', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), [...$this->valid, 'grade_passing' => '11'])
        ->assertSessionHasErrors('grade_passing');
});

it('guarda el escudo en almacenamiento privado y lo sirve por su ruta', function () {
    Storage::fake('local');

    $this->actingAs($this->admin)->put(route('admin.settings.update'), [
        ...$this->valid, 'logo' => UploadedFile::fake()->image('escudo.png', 200, 200),
    ])->assertSessionHasNoErrors();

    Storage::disk('local')->assertExists('institucion/'.app(CurrentSchool::class)->id().'/logo.png');
    $this->get(route('institution.logo'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('guarda el escudo en el almacenamiento compartido cuando hay varios servidores', function () {
    config(['institution.disk' => 's3']);
    Storage::fake('s3');
    Storage::fake('local');

    $this->actingAs($this->admin)->put(route('admin.settings.update'), [
        ...$this->valid, 'logo' => UploadedFile::fake()->image('escudo.png', 200, 200),
    ])->assertSessionHasNoErrors();

    Storage::disk('s3')->assertExists('institucion/'.app(CurrentSchool::class)->id().'/logo.png');
    Storage::disk('local')->assertMissing('institucion/'.app(CurrentSchool::class)->id().'/logo.png');
    $this->get(route('institution.logo'))->assertOk();
});

it('rechaza un escudo que no es imagen o es muy pesado', function (UploadedFile $file) {
    Storage::fake('local');

    $this->actingAs($this->admin)->put(route('admin.settings.update'), [...$this->valid, 'logo' => $file])
        ->assertSessionHasErrors('logo');
})->with([
    'php disfrazado' => fn () => UploadedFile::fake()->create('escudo.png', 10, 'application/x-php'),
    'muy pesado' => fn () => UploadedFile::fake()->image('escudo.png')->size(2048),
]);

it('responde 404 cuando no hay escudo', function () {
    $this->get(route('institution.logo'))->assertNotFound();
});

it('crea la primera cuenta de administración desde la consola', function () {
    $this->artisan('softedured:crear-admin', ['usuario' => 'rectoria', 'correo' => 'rectoria@colegio.test'])
        ->expectsOutputToContain('Cuenta rectoria creada.')
        ->expectsOutputToContain('/restablecer/')
        ->assertSuccessful();

    expect(User::query()->where('username', 'rectoria')->sole()->hasRole(RoleSlug::Administrator))->toBeTrue();

    $this->artisan('softedured:crear-admin', ['usuario' => 'rectoria', 'correo' => 'otro@colegio.test'])->assertFailed();
});
