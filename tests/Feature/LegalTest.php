<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    config(['legal.controller.email' => 'datos@colegio.test', 'legal.controller.name' => 'Colegio de Prueba']);
});

it('muestra la política y los términos sin iniciar sesión, con el responsable', function () {
    $this->get(route('legal.privacy'))->assertOk()
        ->assertSee('Ley 1581 de 2012')->assertSee('Colegio de Prueba')->assertSee('datos@colegio.test');
    $this->get(route('legal.terms'))->assertOk()->assertSee('Términos de uso');
    $this->get(route('inicio'))->assertSee(route('legal.privacy'));
});

it('pide la autorización antes de usar la app', function () {
    $user = grant(User::factory()->withoutConsent()->create(), RoleSlug::Teacher);

    $this->actingAs($user)->get(route('panel'))->assertRedirect(route('consent.create'));
    $this->actingAs($user)->get(route('grades.index'))->assertRedirect(route('consent.create'));
    $this->actingAs($user)->get(route('consent.create'))
        ->assertOk()
        ->assertSee('name="accept[privacy]"', false)
        ->assertDontSee('checked', false)
        ->assertDontSee('accept[minors]', false);
});

it('no acepta sin marcar las casillas', function () {
    $user = grant(User::factory()->withoutConsent()->create(), RoleSlug::Teacher);

    $this->actingAs($user)->post(route('consent.store'), ['accept' => ['privacy' => '1']])
        ->assertSessionHasErrors('accept.terms');

    expect(Consent::query()->where('user_id', $user->id)->count())->toBe(0);
});

it('guarda la prueba del consentimiento: quién, qué versión, cuándo y la IP con hash', function () {
    $user = grant(User::factory()->withoutConsent()->create(), RoleSlug::Teacher);

    $this->actingAs($user)
        ->post(route('consent.store'), ['accept' => ['privacy' => '1', 'terms' => '1']], ['REMOTE_ADDR' => '203.0.113.7'])
        ->assertRedirect(route('panel'));

    $consent = Consent::query()->where('user_id', $user->id)->where('document', Consent::PRIVACY)->sole();
    expect($consent->version)->toBe(config('legal.privacy_version'))
        ->and($consent->accepted_at)->not->toBeNull()
        ->and($consent->ip_hash)->toHaveLength(64)->not->toContain('203.0.113.7')
        ->and(AuditLog::query()->where('action', 'legal.consent.accepted')->exists())->toBeTrue();

    $this->actingAs($user)->get(route('panel'))->assertOk();
});

it('pide al acudiente autorizar los datos de los menores a su cargo', function () {
    $attendant = grant(Student::factory()->create()->attendant->user, RoleSlug::Attendant);
    $attendant->consents()->delete();

    $this->actingAs($attendant)
        ->post(route('consent.store'), ['accept' => ['privacy' => '1', 'terms' => '1']])
        ->assertSessionHasErrors('accept.minors');
});

it('vuelve a pedir la autorización cuando cambia la versión de la política', function () {
    $user = grant(User::factory()->create(), RoleSlug::Teacher);
    $this->actingAs($user)->get(route('panel'))->assertOk();

    config(['legal.privacy_version' => '2099-01-01']);

    $this->actingAs($user)->get(route('panel'))->assertRedirect(route('consent.create'));
    expect($user->pendingConsents())->toBe([Consent::PRIVACY]);
});

it('deja ver y descargar los datos propios sin la contraseña', function () {
    $user = grant(User::factory()->create(['first_name' => 'Marta']), RoleSlug::Teacher);

    $this->actingAs($user)->get(route('my-data.show'))->assertOk()->assertSee('Marta');

    $response = $this->actingAs($user)->get(route('my-data.download'))->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="mis-datos.json"');

    expect($response->json('persona.correo'))->toBe($user->email)
        ->and($response->json('autorizaciones'))->not->toBeEmpty()
        ->and($response->getContent())->not->toContain($user->password)
        ->and(AuditLog::query()->where('action', 'legal.data.exported')->exists())->toBeTrue();
});

it('incluye las notas e inasistencias del estudiante en su descarga', function () {
    ['student' => $student] = teaching();
    $user = grant($student->user, RoleSlug::Student);

    $response = $this->actingAs($user)->get(route('my-data.download'))->assertOk();

    expect($response->json())->toHaveKeys(['notas', 'inasistencias']);
});
