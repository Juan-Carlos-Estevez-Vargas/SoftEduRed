<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
});

it('limita las peticiones generales por persona y responde 429 en español', function () {
    config(['limits.app_per_minute' => 3]);
    $user = grant(User::factory()->create(), RoleSlug::Teacher);

    foreach (range(1, 3) as $_) {
        $this->actingAs($user)->get(route('panel'))->assertOk();
    }

    $this->actingAs($user)->get(route('panel'))
        ->assertStatus(429)
        ->assertSee('Demasiadas solicitudes')
        ->assertHeader('Retry-After');
});

it('cuenta aparte a cada persona', function () {
    config(['limits.app_per_minute' => 2]);
    $a = grant(User::factory()->create(), RoleSlug::Teacher);
    $b = grant(User::factory()->create(), RoleSlug::Teacher);

    $this->actingAs($a)->get(route('panel'));
    $this->actingAs($a)->get(route('panel'));
    $this->actingAs($a)->get(route('panel'))->assertStatus(429);

    $this->actingAs($b)->get(route('panel'))->assertOk();
});

it('limita las escrituras de docentes sin afectar las lecturas', function () {
    config(['limits.writes_per_minute' => 2]);
    ['teacher' => $teacher, 'courseSubject' => $cs] = teaching();
    $save = fn () => $this->actingAs($teacher)->put(route('attendance.update', $cs), ['date' => today()->toDateString()]);

    $save()->assertRedirect();
    $save()->assertRedirect();
    $save()->assertStatus(429);

    $this->actingAs($teacher)->get(route('attendance.index'))->assertOk();
});

it('limita las descargas de datos', function () {
    config(['limits.exports_per_minute' => 1]);
    $user = grant(User::factory()->create(), RoleSlug::Teacher);

    $this->actingAs($user)->get(route('my-data.download'))->assertOk();
    $this->actingAs($user)->get(route('my-data.download'))->assertStatus(429);
});

it('muestra páginas de error propias en español', function () {
    $this->get('/no-existe')->assertNotFound()->assertSee('No encontramos la página');
});
