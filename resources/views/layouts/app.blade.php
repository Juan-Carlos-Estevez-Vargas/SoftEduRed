<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="SoftEduRed: notas y asistencia de la institución educativa.">
    <title>@yield('title', 'Inicio') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @if (config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</head>
<body>
    <a class="saltar" href="#contenido">Saltar al contenido</a>
    @auth
        <header class="barra">
            <strong>{{ config('app.name') }}</strong>
            <form method="POST" action="{{ route('logout') }}" class="en-linea">
                @csrf
                <button type="submit" class="secundario">Cerrar sesión</button>
            </form>
        </header>
    @endauth
    <main id="contenido">
        @yield('content')
    </main>
</body>
</html>
