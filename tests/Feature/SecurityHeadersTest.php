<?php

declare(strict_types=1);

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
