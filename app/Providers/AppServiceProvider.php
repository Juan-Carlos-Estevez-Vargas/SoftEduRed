<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // En producción todo va por HTTPS (la cabecera HSTS la pone SecurityHeaders).
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Contraseñas: 10 caracteres con letras y números; en producción, además,
        // que no aparezcan en filtraciones conocidas (Have I Been Pwned).
        Password::defaults(function () {
            $rule = Password::min(10)->letters()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Límite por IP en las rutas públicas de acceso, aparte del límite por cuenta.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(20)->by((string) $request->ip()));

    }
}
