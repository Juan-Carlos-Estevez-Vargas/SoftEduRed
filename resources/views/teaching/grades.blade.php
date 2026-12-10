@extends('layouts.app')

@section('title', 'Notas')

@section('content')
    <h1>Notas · {{ $courseSubject->label() }}</h1>
    @if (! $period)
        <p>No hay periodos académicos. La administración los crea en Catálogos.</p>
    @else
        <form method="GET" action="{{ route('grades.edit', $courseSubject) }}" class="acciones no-imprimir" data-tour="Escoge el periodo. Solo se editan los periodos abiertos." data-tour-order="1">
            <label for="periodo">Periodo</label>
            <select id="periodo" name="periodo">
                @foreach ($periods as $p)
                    <option value="{{ $p->id }}" @selected($p->is($period))>{{ $p->label() }}{{ $p->is_open ? '' : ' (cerrado)' }}</option>
                @endforeach
            </select>
            <button type="submit" class="secundario">Ver</button>
        </form>

        <form method="POST" action="{{ route('grades.update', [$courseSubject, $period]) }}">
            @csrf @method('PUT')
            <div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">
            <table data-tour="Escribe la nota de cada estudiante con máximo un decimal, y una observación si hace falta." data-tour-order="2">
                <caption>Notas de {{ $institution->formatScore($institution->gradeMin()) }} a {{ $institution->formatScore($institution->gradeMax()) }}. Se aprueba con {{ $institution->formatScore($institution->gradePassing()) }}. {{ $period->is_open ? '' : 'El periodo está cerrado.' }}</caption>
                <thead><tr><th scope="col">Estudiante</th><th scope="col">Nota</th><th scope="col">Observación</th></tr></thead>
                <tbody>
                    @forelse ($courseSubject->course?->students ?? [] as $student)
                        @php($grade = $grades->get($student->id))
                        <tr>
                            <td>{{ $student->user?->fullName() }}</td>
                            <td><input type="number" name="scores[{{ $student->id }}]" min="{{ $institution->gradeMin() }}" max="{{ $institution->gradeMax() }}" step="0.1" value="{{ old('scores.'.$student->id, $grade?->score) }}" aria-label="Nota de {{ $student->user?->fullName() }}" @disabled(! $period->is_open)></td>
                            <td><input type="text" name="observations[{{ $student->id }}]" maxlength="255" value="{{ old('observations.'.$student->id, $grade?->observation) }}" aria-label="Observación de {{ $student->user?->fullName() }}" @disabled(! $period->is_open)></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">El curso no tiene estudiantes.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            @if ($period->is_open)
                <button type="submit" data-tour="Guarda. Las notas en rojo quedan por debajo de la nota para aprobar." data-tour-order="3">Guardar notas</button>
            @endif
        </form>
    @endif
@endsection
