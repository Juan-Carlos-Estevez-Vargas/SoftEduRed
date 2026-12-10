<?php

declare(strict_types=1);

it('muestra la página de inicio en español y sin indexar', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="es">', escape: false)
        ->assertSee(route('login'))
        ->assertSee('noindex', escape: false);
});

it('bloquea a los buscadores en robots.txt', function () {
    expect(file_get_contents(public_path('robots.txt')))->toContain('Disallow: /');
});
