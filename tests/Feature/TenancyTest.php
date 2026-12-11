<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\DocumentType;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Support\Institution;
use App\Support\Tenancy\BelongsToSchool;
use App\Support\Tenancy\CurrentSchool;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/*
 * Varios colegios en una sola instalación (ADR 0004): ningún colegio puede ver,
 * cambiar ni iniciar sesión sobre los datos de otro.
 */
beforeEach(function () {
    config(['tenancy.mode' => 'multi', 'tenancy.base_domain' => 'softedured.test']);
    $this->current = app(CurrentSchool::class);

    $this->schoolA = School::factory()->create(['slug' => 'colegioa', 'name' => 'Colegio A']);
    $this->schoolB = School::factory()->create(['slug' => 'colegiob', 'name' => 'Colegio B']);

    foreach (['A' => $this->schoolA, 'B' => $this->schoolB] as $key => $school) {
        $this->current->run($school, function () use ($key) {
            $this->seed(CatalogSeeder::class);
            $this->{"admin{$key}"} = grant(User::factory()->create(['username' => 'rectoria']), RoleSlug::Administrator);
            $this->{"student{$key}"} = Student::factory()->create()->load('user');
        });
    }
});

function on(School $school, string $path = '/'): string
{
    return 'http://'.$school->slug.'.softedured.test'.$path;
}

it('responde 404 en un dominio que no es de ningún colegio', function () {
    $this->get('http://otro.softedured.test/ingresar')->assertNotFound();
    $this->get('http://softedured.test/ingresar')->assertNotFound();
    $this->get('http://a.b.softedured.test/ingresar')->assertNotFound();
});

it('responde 404 cuando el colegio está inactivo', function () {
    $this->schoolB->update(['is_active' => false]);

    $this->get(on($this->schoolB, '/ingresar'))->assertNotFound();
});

it('reconoce un colegio por su dominio propio', function () {
    $this->schoolA->update(['domain' => 'notas.colegioa.edu.co']);

    $this->get('http://notas.colegioa.edu.co/ingresar')->assertOk();
});

it('permite el mismo usuario y el mismo curso en dos colegios', function () {
    expect(User::query()->withoutGlobalScopes()->where('username', 'rectoria')->count())->toBe(2);

    $this->current->run($this->schoolA, fn () => Course::query()->create(['name' => 'Sexto A']));
    $this->current->run($this->schoolB, fn () => Course::query()->create(['name' => 'Sexto A']));

    expect(Course::query()->withoutGlobalScopes()->where('name', 'Sexto A')->count())->toBe(2);
});

it('no deja iniciar sesión con una cuenta de otro colegio', function () {
    $this->post(on($this->schoolB, '/ingresar'), ['login' => $this->adminA->email, 'password' => 'password'])
        ->assertSessionHasErrors('login');
    $this->assertGuest();

    $this->post(on($this->schoolA, '/ingresar'), ['login' => $this->adminA->email, 'password' => 'password'])
        ->assertRedirect();
    $this->assertAuthenticatedAs($this->adminA);
});

it('no muestra ni deja abrir los estudiantes de otro colegio', function () {
    $this->actingAs($this->adminA)
        ->get(on($this->schoolA, '/estudiantes/'.$this->studentB->id))
        ->assertNotFound();

    $this->actingAs($this->adminA)
        ->get(on($this->schoolA, '/admin/usuarios'))
        ->assertOk()
        ->assertDontSee($this->studentB->user->surname);
});

it('no reconoce la sesión de un colegio en otro', function () {
    $this->post(on($this->schoolA, '/ingresar'), ['login' => 'rectoria', 'password' => 'password']);
    $this->assertAuthenticatedAs($this->adminA);
    $this->get(on($this->schoolA, '/panel'))->assertOk();

    // La misma sesión llevada a otro subdominio no encuentra al usuario: el alcance lo filtra.
    app('auth')->forgetGuards();
    $this->get(on($this->schoolB, '/panel'))->assertRedirect(route('login'));
});

it('no deja usar en un formulario registros de otro colegio', function () {
    $courseB = $this->current->run($this->schoolB, fn () => Course::query()->create(['name' => 'Once B']));

    $this->actingAs($this->adminA)
        ->post(on($this->schoolA, '/admin/asignaturas'), ['name' => 'Física', 'courses' => [$courseB->id]])
        ->assertSessionHasErrors('courses.0');
});

it('guarda la configuración y la auditoría de cada colegio por separado', function () {
    $this->current->run($this->schoolA, fn () => app(Institution::class)->save(['name' => 'Colegio San José']));

    $this->current->run($this->schoolB, function () {
        expect((new Institution)->name())->toBe('Colegio B');
    });
    $this->current->run($this->schoolA, function () {
        expect((new Institution)->name())->toBe('Colegio San José');
    });

    $this->post(on($this->schoolA, '/ingresar'), ['login' => 'rectoria', 'password' => 'password']);
    $this->current->run($this->schoolB, fn () => expect(AuditLog::query()->count())->toBe(0));
    $this->current->run($this->schoolA, fn () => expect(AuditLog::query()->where('action', 'auth.login')->count())->toBe(1));
});

it('no deja crear registros sin colegio ni pasarlos de un colegio a otro', function () {
    $this->current->set(null);
    expect(fn () => Course::query()->create(['name' => 'Huérfano']))->toThrow(LogicException::class);

    $course = $this->current->run($this->schoolA, fn () => Course::query()->create(['name' => 'Séptimo A']));
    $course->school_id = $this->schoolB->id;
    expect(fn () => $course->save())->toThrow(LogicException::class);
});

it('filtra por colegio todo modelo cuya tabla tiene school_id', function () {
    $missing = collect(glob(app_path('Models/*.php')))
        ->map(fn (string $file) => 'App\\Models\\'.basename($file, '.php'))
        ->filter(fn (string $class) => is_subclass_of($class, Model::class))
        ->filter(fn (string $class) => Schema::hasColumn((new $class)->getTable(), 'school_id'))
        ->reject(fn (string $class) => in_array(BelongsToSchool::class, class_uses_recursive($class), true))
        ->values()
        ->all();

    expect($missing)->toBe([]);
});

it('crea un colegio con sus catálogos y su primera cuenta desde la consola', function () {
    $this->artisan('softedured:crear-colegio', ['slug' => 'sanjose', 'nombre' => 'Colegio San José'])
        ->expectsOutputToContain('http://sanjose.softedured.test/')
        ->assertSuccessful();

    $this->artisan('softedured:crear-admin', ['usuario' => 'rectoria', 'correo' => 'rectoria@sanjose.test', '--colegio' => 'sanjose'])
        ->expectsOutputToContain('http://sanjose.softedured.test/restablecer/')
        ->assertSuccessful();

    $school = School::query()->where('slug', 'sanjose')->sole();
    $this->current->run($school, function () {
        expect(DocumentType::query()->where('code', 'CC')->exists())->toBeTrue()
            ->and(User::query()->where('username', 'rectoria')->sole()->hasRole(RoleSlug::Administrator))->toBeTrue();
    });
});

it('rechaza subdominios inválidos o reservados', function (string $slug) {
    $this->artisan('softedured:crear-colegio', ['slug' => $slug, 'nombre' => 'X'])->assertFailed();
})->with(['www', '-malo', 'con.punto', 'colegioa']);

it('solo autoriza certificados HTTPS para dominios de colegios activos', function () {
    $this->schoolB->update(['is_active' => false]);

    $this->get('/_tls/permitido?domain=colegioa.softedured.test')->assertOk();
    $this->get('/_tls/permitido?domain=colegiob.softedured.test')->assertNotFound();
    $this->get('/_tls/permitido?domain=ataque.example.com')->assertNotFound();
    $this->get('/_tls/permitido')->assertNotFound();
});
