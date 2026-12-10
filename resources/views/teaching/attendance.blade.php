@extends('layouts.app')

@section('title', 'Asistencia')

@section('content')
    <h1>Asistencia · {{ $courseSubject->label() }}</h1>
    <form method="GET" action="{{ route('attendance.edit', $courseSubject) }}" class="acciones no-imprimir">
        <label for="fecha">Fecha</label>
        <input id="fecha" name="fecha" type="date" value="{{ $date }}" max="{{ today()->toDateString() }}">
        <button type="submit" class="secundario">Ver</button>
    </form>

    <form method="POST" action="{{ route('attendance.update', $courseSubject) }}">
        @csrf @method('PUT')
        <input type="hidden" name="date" value="{{ $date }}">
        <table>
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
        <button type="submit">Guardar asistencia</button>
    </form>
@endsection
