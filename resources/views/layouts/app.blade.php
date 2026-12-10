<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="SoftEduRed: notas y asistencia de la institución educativa.">
    <title>@yield('title', 'Inicio') · {{ config('app.name') }}</title>
    <meta name="theme-color" content="#1d4ed8">
    <link rel="manifest" href="{{ \App\Support\Asset::url('manifest.webmanifest') }}">
    <link rel="icon" href="{{ \App\Support\Asset::url('favicon.ico') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/app.css') }}">
    @if (config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    @auth
        <script src="{{ \App\Support\Asset::url('js/app.js') }}" defer></script>
        <script src="{{ \App\Support\Asset::url('js/tour.js') }}" defer></script>
    @endauth
</head>
<body data-page="{{ Route::currentRouteName() }}">
    <a class="saltar" href="#contenido">Saltar al contenido</a>
    @auth
        @php($me = auth()->user())
        <header class="barra">
            <a class="marca" href="{{ route('panel') }}" data-tour-page="panel" data-tour="Con el nombre de la app vuelves siempre al panel." data-tour-order="1"><strong>{{ config('app.name') }}</strong></a>
            <button type="button" class="secundario menu-boton" aria-expanded="false" aria-controls="menu-principal" hidden data-tour-page="panel" data-tour="En el celular, toca Menú para ir a cada sección." data-tour-order="2">Menú</button>
            <nav aria-label="Principal" class="menu" id="menu-principal">
                @if ($me->hasRole(\App\Enums\RoleSlug::Administrator) || $me->hasRole(\App\Enums\RoleSlug::Teacher))
                    <a href="{{ route('attendance.index') }}" data-tour-page="panel" data-tour="En Asistencia marcas quién faltó a tus clases cada día." data-tour-order="2">Asistencia</a>
                    <a href="{{ route('grades.index') }}" data-tour-page="panel" data-tour="En Notas registras las notas de cada periodo abierto." data-tour-order="3">Notas</a>
                @endif
                @if ($me->hasRole(\App\Enums\RoleSlug::Administrator))
                    <a href="{{ route('admin.users.index') }}" data-tour-page="panel" data-tour="En Usuarios creas docentes, acudientes y estudiantes. Cada uno recibe un correo para crear su contraseña." data-tour-order="4">Usuarios</a>
                    <a href="{{ route('admin.subjects.index') }}" data-tour-page="panel" data-tour="En Asignaturas defines qué se dicta, quién lo dicta y en qué cursos." data-tour-order="5">Asignaturas</a>
                    <a href="{{ route('admin.catalogs.index', 'cursos') }}" data-tour-page="panel" data-tour="En Catálogos están los cursos, los periodos académicos y las listas básicas." data-tour-order="6">Catálogos</a>
                    <a href="{{ route('admin.settings.edit') }}" data-tour-page="panel" data-tour="En Institución pones el nombre, el NIT, el escudo y la escala de notas de tu colegio. Empieza por aquí." data-tour-order="7">Institución</a>
                    <a href="{{ route('admin.audit.index') }}" data-tour-page="panel" data-tour="En Auditoría ves quién hizo qué y cuándo." data-tour-order="8">Auditoría</a>
                @endif
                <a href="{{ route('my-data.show') }}" data-tour-page="panel" data-tour="En Mis datos ves y descargas tu información personal." data-tour-order="9">Mis datos</a>
                <button type="button" class="secundario" id="tour-iniciar" hidden data-tour="Con este botón vuelves a ver el tutorial de la página en la que estés." data-tour-order="10">Tutorial</button>
                <form method="POST" action="{{ route('logout') }}" class="en-linea">
                    @csrf
                    <button type="submit" class="secundario">Cerrar sesión</button>
                </form>
            </nav>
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
        <span>Responsable: {{ $institution->name() }}</span>
    </footer>
</body>
</html>
