@extends('layouts.app')

@section('title', 'Asistencia')

@section('content')
    <h1>Asistencia · {{ $courseSubject->label() }}</h1>
    <form method="GET" action="{{ route('attendance.edit', $courseSubject) }}" class="acciones no-imprimir" data-tour="Escoge la fecha de la clase. No se aceptan fechas futuras." data-tour-order="1">
        <label for="fecha">Fecha</label>
        <input id="fecha" name="fecha" type="date" value="{{ $date }}" max="{{ today()->toDateString() }}">
        <button type="submit" class="secundario">Ver</button>
    </form>

    <form method="POST" action="{{ route('attendance.update', $courseSubject) }}">
        @csrf @method('PUT')
        <input type="hidden" name="date" value="{{ $date }}">
        <div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">
        <table data-tour="Marca a quien faltó. Si trajo excusa, marca también Justificada." data-tour-order="2">
            <caption>Marca a quienes faltaron el {{ $date }}</caption>
            <thead><tr><th scope="col">Estudiante</th><th scope="col">Faltó</th><th scope="col">Justificada</th></tr></thead>
            <tbody>
                @forelse ($courseSubject->course?->students ?? [] as $student)
                    @php($absence = $absences->get($student->id))
                    <tr>
                        <td>{{ $student->user?->fullName() }}</td>
                        <td><input type="checkbox" name="absent[]" value="{{ $student->id }}" aria-label="Faltó: {{ $student->user?->fullName() }}" @checked($absence)></td>
                        <td><input type="checkbox" name="justified[]" value="{{ $student->id }}" aria-label="Justificada: {{ $student->user?->fullName() }}" @checked($absence?->is_justified)></td>
                    </tr>
                @empty
                    <tr><td colspan="3">El curso no tiene estudiantes.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <button type="submit" data-tour="Guarda. Puedes volver a la misma fecha para corregir." data-tour-order="3">Guardar asistencia</button>
    </form>
@endsection
