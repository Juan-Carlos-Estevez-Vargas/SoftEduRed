<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="SoftEduRed: notas y asistencia de la institución educativa.">
    <title>{{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f5f5f5; color: #1f2937; }
        main { max-width: 32rem; padding: 2rem; text-align: center; }
        h1 { margin-bottom: .5rem; }
        @media (prefers-color-scheme: dark) { body { background: #111827; color: #f3f4f6; } }
    </style>
</head>
<body>
    <main id="contenido">
        <h1>{{ config('app.name') }}</h1>
        <p>Notas y asistencia de la institución educativa.</p>
        <p>Estamos reconstruyendo la aplicación. El inicio de sesión llega en la próxima versión.</p>
    </main>
</body>
</html>
