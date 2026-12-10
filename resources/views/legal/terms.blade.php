@extends('layouts.app')

@section('title', 'Términos de uso')

@section('content')
<article class="legal">
    <h1>Términos de uso</h1>
    <p>Versión {{ config('legal.terms_version') }}.</p>

    <h2>1. Qué es</h2>
    <p>{{ config('app.name') }} es la plataforma de {{ config('legal.controller.name') }} para registrar y consultar notas y asistencia.</p>

    <h2>2. Cuentas</h2>
    <ul>
        <li>La institución crea las cuentas. Cada persona crea su propia contraseña con el enlace que recibe por correo.</li>
        <li>La cuenta es personal: no compartas tu contraseña. Si crees que alguien la conoce, cámbiala y avisa a la institución.</li>
        <li>La institución puede desactivar una cuenta cuando termina la relación con la persona o si se usa mal.</li>
    </ul>

    <h2>3. Uso correcto</h2>
    <ul>
        <li>Usa la información solo para fines académicos.</li>
        <li>Los docentes registran notas y asistencia solo de sus asignaturas, con datos reales.</li>
        <li>No intentes entrar a información que no te corresponde ni afectar el funcionamiento de la plataforma.</li>
    </ul>

    <h2>4. Datos personales</h2>
    <p>Se tratan según la <a href="{{ route('legal.privacy') }}">política de tratamiento de datos</a>.</p>

    <h2>5. Disponibilidad</h2>
    <p>La plataforma puede tener pausas por mantenimiento. Las notas oficiales son las que la institución entrega en sus boletines.</p>

    <h2>6. Cierre de la cuenta</h2>
    <p>Para cerrar tu cuenta o pedir que se borren tus datos, escribe a <a href="mailto:{{ config('legal.controller.email') }}">{{ config('legal.controller.email') }}</a>.</p>
</article>
@endsection
