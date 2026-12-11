<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\TurnstileVerifier;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Inicio de sesión con usuario o correo. Limita a 5 intentos por cuenta e IP
 * cada minuto y exige Turnstile cuando está configurado.
 */
class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function authenticate(TurnstileVerifier $turnstile): void
    {
        $this->ensureIsNotRateLimited();

        if (! $turnstile->verify($this->string('cf-turnstile-response')->toString(), $this->ip())) {
            throw ValidationException::withMessages(['login' => __('auth.bot')]);
        }

        $login = $this->string('login')->trim()->toString();
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials = [
            $field => $login,
            'password' => $this->string('password')->toString(),
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        RateLimiter::clear($this->throttleKey());

        /** @var User $user */
        $user = Auth::user();
        if (! $user->roles()->wherePivot('is_active', true)->exists()) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages(['login' => __('auth.no_role')]);
        }
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->throttleKey())]),
        ]);
    }

    private function throttleKey(): string
    {
        $school = app(CurrentSchool::class)->id();

        return Str::transliterate($school.'|'.Str::lower($this->string('login')->toString()).'|'.$this->ip());
    }
}
