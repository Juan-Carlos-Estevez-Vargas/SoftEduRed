<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/app.css') }}">
</head>
<body>
    <main id="contenido">
        <div class="tarjeta">
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <p><a class="boton" href="{{ url('/panel') }}">Volver al inicio</a></p>
        </div>
    </main>
</body>
</html>
