<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->seed(CatalogSeeder::class);
    Notification::fake();
});

it('envía el enlace y responde igual exista o no el correo', function () {
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', __('passwords.sent_generic'));
    $this->post(route('password.email'), ['email' => 'nadie@example.com'])
        ->assertSessionHas('status', __('passwords.sent_generic'));

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

it('cambia la contraseña con un token válido y lo deja inservible', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

    $data = [
        'token' => $token,
        'email' => $user->email,
        'password' => 'nueva-clave-2026',
        'password_confirmation' => 'nueva-clave-2026',
    ];
    $this->post(route('password.update'), $data)->assertRedirect(route('login'));

    expect(Hash::check('nueva-clave-2026', $user->fresh()->password))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'auth.password_reset')->exists())->toBeTrue();

    $this->post(route('password.update'), [...$data, 'password' => 'otra-clave-2027', 'password_confirmation' => 'otra-clave-2027'])
        ->assertSessionHasErrors('email');
});

it('rechaza un token inventado', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => 'inventado',
        'email' => $user->email,
        'password' => 'nueva-clave-2026',
        'password_confirmation' => 'nueva-clave-2026',
    ])->assertSessionHasErrors('email');
});

it('exige una contraseña de al menos 10 caracteres con letras y números', function (string $password) {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors('password');
})->with(['corta1', 'solo-letras-sin-numeros', '12345678901234']);
