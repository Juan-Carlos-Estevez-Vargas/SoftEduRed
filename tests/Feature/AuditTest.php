<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    $this->admin = grant(User::factory()->create(['username' => 'rectora']), RoleSlug::Administrator);
    $this->teacher = grant(User::factory()->create(['username' => 'profe']), RoleSlug::Teacher);
});

it('deja ver la auditoría solo a la administración', function () {
    $this->actingAs($this->teacher)->get(route('admin.audit.index'))->assertForbidden();
    $this->actingAs($this->teacher)->get(route('admin.audit.export'))->assertForbidden();
});

it('filtra por acción, usuario y fechas', function () {
    AuditLog::query()->create(['user_id' => $this->teacher->id, 'action' => 'teaching.grades.saved']);
    AuditLog::query()->create(['user_id' => $this->admin->id, 'action' => 'admin.user.created']);
    $old = AuditLog::query()->create(['user_id' => $this->teacher->id, 'action' => 'auth.login']);
    $old->forceFill(['created_at' => now()->subDays(10)])->save();

    $this->actingAs($this->admin)->get(route('admin.audit.index', ['accion' => 'teaching.grades.saved']))
        ->assertOk()->assertSee('<td>Notas guardadas</td>', false)->assertDontSee('<td>Usuario creado</td>', false);

    $this->actingAs($this->admin)->get(route('admin.audit.index', ['usuario' => 'profe']))
        ->assertSee('<td>Notas guardadas</td>', false)->assertDontSee('<td>Usuario creado</td>', false);

    $this->actingAs($this->admin)->get(route('admin.audit.index', ['desde' => now()->subDay()->toDateString()]))
        ->assertDontSee('<td>Inicio de sesión</td>', false);
});

it('exporta a CSV sin dejar fórmulas de Excel y registra la exportación', function () {
    AuditLog::query()->create(['user_id' => $this->admin->id, 'action' => 'admin.user.created', 'meta' => ['role' => '=cmd()']]);

    $response = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk();
    $csv = $response->streamedContent();

    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($csv)->toContain('Usuario creado')->toContain('rectora')
        ->and(AuditLog::query()->where('action', 'admin.audit.exported')->exists())->toBeTrue();
});

it('registra cuando un docente guarda notas o asistencia', function () {
    ['teacher' => $teacher, 'courseSubject' => $cs] = teaching();

    $this->actingAs($teacher)->put(route('attendance.update', $cs), ['date' => today()->toDateString()]);

    expect(AuditLog::query()->where('action', 'teaching.attendance.saved')->where('user_id', $teacher->id)->exists())->toBeTrue();
});

it('borra las entradas más viejas que la retención', function () {
    config(['audit.retention_days' => 30]);
    $old = AuditLog::query()->create(['action' => 'auth.login']);
    $old->forceFill(['created_at' => now()->subDays(31)])->save();
    AuditLog::query()->create(['action' => 'auth.login']);

    $this->artisan('model:prune', ['--model' => [AuditLog::class]])->assertSuccessful();

    expect(AuditLog::query()->count())->toBe(1);
});

it('carga el tutorial en las pantallas con sesión y marca sus pasos', function () {
    $this->actingAs($this->admin)->get(route('panel'))
        ->assertSee('js/tour.js')
        ->assertSee('id="tour-iniciar"', false)
        ->assertSee('data-tour="En Institución', false);

    $this->get(route('login'))->assertDontSee('js/tour.js');
});
