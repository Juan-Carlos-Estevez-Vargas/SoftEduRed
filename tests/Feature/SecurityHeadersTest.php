<?php

declare(strict_types=1);
use App\Enums\RoleSlug;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

it('envía las cabeceras de seguridad', function () {
    $response = $this->get('/');

    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeaderMissing('Strict-Transport-Security');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->not->toContain('unsafe-inline');
});

it('agrega HSTS cuando la petición llega por HTTPS', function () {
    $this->get('https://localhost/')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('protege los formularios con CSRF', function () {
    expect(file_get_contents(resource_path('views/auth/login.blade.php')))->toContain('@csrf');
});

it('no deja que el navegador guarde páginas con sesión y aísla los recursos', function () {
    $this->seed(CatalogSeeder::class);
    $user = grant(User::factory()->create(), RoleSlug::Teacher);

    $response = $this->actingAs($user)->get(route('panel'))->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Cross-Origin-Resource-Policy'))->toBe('same-origin')
        ->and($response->headers->get('X-Permitted-Cross-Domain-Policies'))->toBe('none');
});

it('pide los archivos estáticos con versión para guardarlos en caché', function () {
    $this->get(route('login'))
        ->assertSee('css/app.css?v=', false)
        ->assertSee('manifest.webmanifest', false);
});
