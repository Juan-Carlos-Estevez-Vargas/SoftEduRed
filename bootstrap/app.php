<?php

declare(strict_types=1);

use App\Http\Controllers\TlsAllowedController;
use App\Http\Middleware\EnsureConsent;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ResolveSchool;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Caddy pregunta aquí antes de sacar un certificado para un subdominio o dominio propio
        // (TLS bajo demanda). Fuera del grupo web: no hay colegio, sesión ni cookies.
        then: fn () => Route::get('/_tls/permitido', TlsAllowedController::class)
            ->middleware('throttle:60,1')
            ->name('tenancy.tls'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Primero el colegio: todo lo demás (sesión, usuario, límites) depende de él.
        $middleware->web(prepend: [ResolveSchool::class]);
        $middleware->web(append: [
            SecurityHeaders::class,
            // Límite general por persona o por IP (ver AppServiceProvider y config/limits.php).
            'throttle:app',
            // Cierra las sesiones viejas cuando cambia la contraseña.
            AuthenticateSession::class,
            EnsureUserIsActive::class,
            EnsureConsent::class,
        ]);
        // Detrás de un balanceador o proxy (Caddy, Nginx, Cloudflare, un balanceador de la nube):
        // TRUSTED_PROXIES con sus IP o rangos separados por coma, o "*" si solo el proxy llega a la app.
        // Sin esto Laravel no ve el HTTPS ni la IP real, y los límites por IP fallan.
        $proxies = env('TRUSTED_PROXIES');
        if (is_string($proxies) && $proxies !== '') {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        $middleware->alias(['role' => EnsureUserHasRole::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('panel'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
