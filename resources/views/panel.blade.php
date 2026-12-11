@extends('layouts.app')

@section('inline_errors', '1')
@section('title', 'Panel')

@section('content')
    <h1>Hola, {{ $user->first_name }}</h1>
    <p>Roles: {{ $roles->pluck('name')->join(', ') ?: 'ninguno' }}</p>

    <section class="tarjeta ancha" aria-labelledby="estudiantes" data-tour="Aquí ves solo los estudiantes que te corresponden. Toca un nombre para ver sus notas e inasistencias." data-tour-order="11">
        <h2 id="estudiantes">Estudiantes</h2>
        @if ($students->isEmpty())
            <p>No tienes estudiantes a cargo.</p>
        @else
            <div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">
            <table>
                <thead><tr><th scope="col">Nombre</th><th scope="col">Curso</th></tr></thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr><td><a href="{{ route('students.show', $student) }}">{{ $student->user?->fullName() }}</a></td><td>{{ $student->course?->name ?? 'Sin curso' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        @endif
    </section>

    <section class="tarjeta ancha" aria-labelledby="seguridad" data-tour="Si dejaste la sesión abierta en otro equipo, ciérrala desde aquí." data-tour-order="12">
        <h2 id="seguridad">Seguridad de la cuenta</h2>
        <p>Si dejaste la sesión abierta en otro equipo, ciérrala desde aquí.</p>
        <form method="POST" action="{{ route('logout.others') }}" novalidate>
            @csrf
            <label for="password">Tu contraseña actual</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p id="password-error" class="error">{{ $message }}</p> @enderror
            <button type="submit">Cerrar sesión en los demás dispositivos</button>
        </form>
    </section>
@endsection
