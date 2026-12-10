@extends('layouts.app')

@section('title', 'Política de tratamiento de datos')

@section('content')
<article class="legal">
    <h1>Política de tratamiento de datos personales</h1>
    <p>Versión {{ config('legal.privacy_version') }}. Cumple la Ley 1581 de 2012 y el Decreto 1377 de 2013 (compilado en el Decreto 1074 de 2015).</p>

    <h2>1. Responsable</h2>
    <p>
        {{ $institution->name() }}@if ($institution->get('nit')), NIT {{ $institution->get('nit') }}@endif.
        Correo: <a href="mailto:{{ $institution->email() }}">{{ $institution->email() }}</a>.
        @if ($institution->get('address')) Dirección: {{ $institution->get('address') }}@if ($institution->get('city')), {{ $institution->get('city') }}@endif. @endif
        @if ($institution->get('phone')) Teléfono: {{ $institution->get('phone') }}. @endif
    </p>

    <h2>2. Qué datos tratamos</h2>
    <ul>
        <li>De identificación: tipo y número de documento, nombres, apellidos y género.</li>
        <li>De contacto: correo, teléfono y dirección.</li>
        <li>Académicos de los estudiantes: curso, asignaturas, notas e inasistencias.</li>
        <li>De la cuenta: usuario, contraseña (guardada solo como hash) y registro de ingresos con la IP cifrada.</li>
    </ul>
    <p>No pedimos datos sensibles (salud, origen étnico, creencias, biometría).</p>

    <h2>3. Para qué los usamos</h2>
    <ul>
        <li>Llevar el registro de notas y asistencia de cada estudiante.</li>
        <li>Mostrar a cada acudiente la información de los estudiantes a su cargo.</li>
        <li>Enviar los correos de la cuenta (crear o recuperar la contraseña).</li>
        <li>Proteger la plataforma: control de acceso y registro de auditoría.</li>
    </ul>
    <p>No vendemos los datos ni los usamos para publicidad.</p>

    <h2>4. Datos de niños, niñas y adolescentes</h2>
    <p>
        Los datos de los estudiantes menores de edad se tratan solo para fines educativos y
        respetando su interés superior (art. 7 de la Ley 1581). Su acudiente, como representante
        legal, da la autorización al entrar por primera vez.
    </p>

    <h2>5. Derechos del titular</h2>
    <p>Tienes derecho a conocer, actualizar, corregir y pedir que se borren tus datos, a pedir prueba de tu autorización, a saber cómo se usan, a revocar la autorización y a quejarte ante la Superintendencia de Industria y Comercio.</p>
    <ul>
        <li>En <strong>Mis datos</strong> puedes ver y descargar tus datos.</li>
        <li>Para corregirlos, borrarlos o revocar la autorización, escribe a <a href="mailto:{{ $institution->email() }}">{{ $institution->email() }}</a>.</li>
        <li>Las consultas se responden en máximo 10 días hábiles y los reclamos en máximo 15 días hábiles.</li>
    </ul>

    <h2>6. Dónde se guardan y por cuánto tiempo</h2>
    <p>
        En el servidor de la institución, con acceso solo para las personas autorizadas según su rol.
        Se guardan mientras la persona tenga relación con la institución y luego el tiempo que exijan
        las normas de archivo académico.
    </p>

    <h2>7. Servicios de terceros y cookies</h2>
    <ul>
        <li>Cloudflare Turnstile, en el inicio de sesión, recibe la IP y datos del navegador para frenar bots.</li>
        <li>El proveedor de correo recibe tu correo y tu nombre para enviar los mensajes de la cuenta.</li>
    </ul>
    <p>Solo usamos las cookies necesarias para la sesión y la protección CSRF. No hay cookies de analítica ni de publicidad.</p>

    <h2>8. Cambios</h2>
    <p>Si esta política cambia, te pediremos aceptarla de nuevo la próxima vez que entres.</p>
</article>
@endsection
