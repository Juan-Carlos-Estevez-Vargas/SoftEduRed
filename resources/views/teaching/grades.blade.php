@extends('layouts.app')

@section('title', 'Notas')

@section('content')
    <h1>Notas · {{ $courseSubject->label() }}</h1>
    @if (! $period)
        <p>No hay periodos académicos. La administración los crea en Catálogos.</p>
    @else
        <form method="GET" action="{{ route('grades.edit', $courseSubject) }}" class="acciones no-imprimir">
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
            <table>
                <caption>Notas de 0,0 a 5,0. Se aprueba con 3,0. {{ $period->is_open ? '' : 'El periodo está cerrado.' }}</caption>
                <thead><tr><th scope="col">Estudiante</th><th scope="col">Nota</th><th scope="col">Observación</th></tr></thead>
                <tbody>
                    @forelse ($courseSubject->course?->students ?? [] as $student)
                        @php($grade = $grades->get($student->id))
                        <tr>
                            <td>{{ $student->user?->fullName() }}</td>
                            <td><input type="number" name="scores[{{ $student->id }}]" min="0" max="5" step="0.1" value="{{ old('scores.'.$student->id, $grade?->score) }}" aria-label="Nota de {{ $student->user?->fullName() }}" @disabled(! $period->is_open)></td>
                            <td><input type="text" name="observations[{{ $student->id }}]" maxlength="255" value="{{ old('observations.'.$student->id, $grade?->observation) }}" aria-label="Observación de {{ $student->user?->fullName() }}" @disabled(! $period->is_open)></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">El curso no tiene estudiantes.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($period->is_open)
                <button type="submit">Guardar notas</button>
            @endif
        </form>
    @endif
@endsection
