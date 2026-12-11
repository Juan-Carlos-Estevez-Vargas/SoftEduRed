<?php

declare(strict_types=1);

use Illuminate\Http\Request;

/*
 * Detrás de Caddy o de un balanceador, la app debe ver la IP real y el HTTPS solo
 * cuando el proxy es de confianza (TRUSTED_PROXIES). Si no, alguien podría falsear
 * X-Forwarded-For para saltarse los límites por IP.
 */
afterEach(function () {
    Request::setTrustedProxies([], 0);
});

it('ignora X-Forwarded-For cuando no hay proxies de confianza', function () {
    Route::get('/_ip', fn (Request $request) => $request->ip().'|'.($request->secure() ? 'https' : 'http'));

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Proto' => 'https'])
        ->get('/_ip')
        ->assertSeeText('10.0.0.5|http');
});
