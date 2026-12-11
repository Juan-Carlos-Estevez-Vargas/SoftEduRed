<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Institution;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentSchool::class);
        $this->app->scoped(Institution::class);
    }

    public function boot(): void
    {
        // Fuera de producción, una consulta perezosa (N+1) o un campo que no se
        // puede guardar rompen la prueba en vez de pasar en silencio.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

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
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(20)->by(app(CurrentSchool::class)->id().'|'.$request->ip()));

        // Límite general de toda la app: por persona si inició sesión, si no por IP.
        RateLimiter::for('app', fn (Request $request) => Limit::perMinute((int) config('limits.app_per_minute'))
            ->by($request->user()?->getAuthIdentifier() !== null ? 'u:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip()));

        // Escrituras (guardar notas, asistencia, cambios de administración): por persona y por IP.
        RateLimiter::for('writes', fn (Request $request) => $request->isMethodSafe()
            ? Limit::none()
            : [
                Limit::perMinute((int) config('limits.writes_per_minute'))->by('u:'.($request->user()?->getAuthIdentifier() ?? 'anon')),
                Limit::perMinute((int) config('limits.writes_per_minute') * 3)->by('ip:'.$request->ip()),
            ]);

        // Descargas pesadas (auditoría, mis datos): pocas por persona.
        RateLimiter::for('exports', fn (Request $request) => Limit::perMinute((int) config('limits.exports_per_minute'))
            ->by('u:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // Todas las vistas reciben los datos de la institución que usa esta instalación.
        View::composer('*', fn ($view) => $view->with('institution', $this->app->make(Institution::class)));

    }
}
