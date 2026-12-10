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
        @php($me = auth()->user())
        <header class="barra">
            <nav aria-label="Principal" class="menu">
                <a href="{{ route('panel') }}"><strong>{{ config('app.name') }}</strong></a>
                @if ($me->hasRole(\App\Enums\RoleSlug::Administrator) || $me->hasRole(\App\Enums\RoleSlug::Teacher))
                    <a href="{{ route('attendance.index') }}">Asistencia</a>
                    <a href="{{ route('grades.index') }}">Notas</a>
                @endif
                @if ($me->hasRole(\App\Enums\RoleSlug::Administrator))
                    <a href="{{ route('admin.users.index') }}">Usuarios</a>
                    <a href="{{ route('admin.subjects.index') }}">Asignaturas</a>
                    <a href="{{ route('admin.catalogs.index', 'cursos') }}">Catálogos</a>
                @endif
                <a href="{{ route('my-data.show') }}">Mis datos</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="en-linea">
                @csrf
                <button type="submit" class="secundario">Cerrar sesión</button>
            </form>
        </header>
    @endauth
    <main id="contenido">
        @include('partials.status')
        @if ($errors->any() && ! View::hasSection('inline_errors'))
            <div class="error" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
    <footer class="pie">
        <a href="{{ route('legal.privacy') }}">Política de tratamiento de datos</a>
        <a href="{{ route('legal.terms') }}">Términos de uso</a>
        <span>Responsable: {{ config('legal.controller.name') }}</span>
    </footer>
</body>
</html>
