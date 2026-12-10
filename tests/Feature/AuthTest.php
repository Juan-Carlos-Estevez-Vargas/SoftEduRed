<?php

declare(strict_types=1);

use App\Enums\RoleSlug;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => $this->seed(CatalogSeeder::class));

function userWithRole(RoleSlug $role = RoleSlug::Teacher, array $attributes = []): User
{
    $user = User::factory()->create(['password' => 'clave-segura-123', ...$attributes]);
    $user->roles()->attach(Role::query()->where('slug', $role->value)->firstOrFail());

    return $user;
}

it('muestra el formulario de ingreso', function () {
    $this->get(route('login'))->assertOk()->assertSee('Ingresar');
});

it('ingresa con usuario y regenera la sesión', function () {
    $user = userWithRole();
    $this->get(route('login'));
    $before = session()->getId();

    $this->post(route('login.store'), ['login' => $user->username, 'password' => 'clave-segura-123'])
        ->assertRedirect(route('panel'));

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($before)
        ->and(AuditLog::query()->where('action', 'auth.login')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('ingresa con correo', function () {
    $user = userWithRole();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'clave-segura-123'])
        ->assertRedirect(route('panel'));

    $this->assertAuthenticatedAs($user);
});

it('rechaza una contraseña equivocada sin decir si el usuario existe', function () {
    $user = userWithRole();

    $this->from(route('login'))
        ->post(route('login.store'), ['login' => $user->username, 'password' => 'otra-clave-999'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['login' => 'Usuario o contraseña incorrectos.']);

    $this->post(route('login.store'), ['login' => 'no-existe', 'password' => 'otra-clave-999'])
        ->assertSessionHasErrors(['login' => 'Usuario o contraseña incorrectos.']);

    $this->assertGuest();
    expect(AuditLog::query()->where('action', 'auth.failed')->count())->toBe(2);
});

it('no deja entrar a una cuenta inactiva', function () {
    $user = userWithRole();
    $user->forceFill(['is_active' => false])->save();

    $this->post(route('login.store'), ['login' => $user->username, 'password' => 'clave-segura-123'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('no deja entrar a una cuenta sin rol activo', function () {
    $user = User::factory()->create(['password' => 'clave-segura-123']);

    $this->post(route('login.store'), ['login' => $user->username, 'password' => 'clave-segura-123'])
        ->assertSessionHasErrors(['login' => 'Tu cuenta no tiene un rol activo. Habla con la administración.']);

    $this->assertGuest();
});

it('bloquea la cuenta un rato después de 5 intentos fallidos', function () {
    $user = userWithRole();

    foreach (range(1, 5) as $_) {
        $this->post(route('login.store'), ['login' => $user->username, 'password' => 'mala-clave-000']);
    }

    $this->post(route('login.store'), ['login' => $user->username, 'password' => 'clave-segura-123'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
    expect(session('errors')->first('login'))->toContain('Demasiados intentos')
        ->and(AuditLog::query()->where('action', 'auth.lockout')->exists())->toBeTrue();
});

it('exige Turnstile cuando está configurado', function () {
    config(['services.turnstile.secret_key' => 'secreto-de-prueba']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);
    $user = userWithRole();

    $this->post(route('login.store'), ['login' => $user->username, 'password' => 'clave-segura-123'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('deja entrar cuando Turnstile valida el token', function () {
    config(['services.turnstile.secret_key' => 'secreto-de-prueba']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
    $user = userWithRole();

    $this->post(route('login.store'), [
        'login' => $user->username,
        'password' => 'clave-segura-123',
        'cf-turnstile-response' => 'token-valido',
    ])->assertRedirect(route('panel'));

    $this->assertAuthenticatedAs($user);
    Http::assertSent(fn ($request) => $request['secret'] === 'secreto-de-prueba' && $request['response'] === 'token-valido');
});

it('trata un error de red de Turnstile como fallo', function () {
    config(['services.turnstile.secret_key' => 'secreto-de-prueba']);
    Http::fake(fn () => throw new RuntimeException('sin red'));
    $user = userWithRole();

    $this->post(route('login.store'), [
        'login' => $user->username,
        'password' => 'clave-segura-123',
        'cf-turnstile-response' => 'token',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('manda al ingreso a quien no tiene sesión', function () {
    $this->get(route('panel'))->assertRedirect(route('login'));
});

it('cierra la sesión', function () {
    $user = userWithRole();

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
});

it('cierra las demás sesiones solo con la contraseña correcta', function () {
    $user = userWithRole();

    $this->actingAs($user)->from(route('panel'))
        ->post(route('logout.others'), ['password' => 'equivocada-123'])
        ->assertSessionHasErrors('password');

    $this->actingAs($user)->from(route('panel'))
        ->post(route('logout.others'), ['password' => 'clave-segura-123'])
        ->assertRedirect(route('panel'))
        ->assertSessionHas('status');
});

it('saca a una persona cuya cuenta se desactivó con la sesión abierta', function () {
    $user = userWithRole();
    $this->actingAs($user);
    $user->forceFill(['is_active' => false])->save();

    $this->get(route('panel'))->assertRedirect(route('login'));

    $this->assertGuest();
});

it('no deja ver el ingreso a quien ya tiene sesión', function () {
    $this->actingAs(userWithRole())->get(route('login'))->assertRedirect(route('panel'));
});
