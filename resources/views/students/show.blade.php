@extends('layouts.app')

@section('title', $student->user?->fullName())

@section('content')
    <div class="acciones">
        <h1>{{ $student->user?->fullName() }}</h1>
        <a class="boton" href="{{ route('students.report', $student) }}">Ver boletín</a>
    </div>
    <p>Curso: {{ $student->course?->name ?? 'Sin curso' }} · Acudiente: {{ $student->attendant?->user?->fullName() }}</p>

    <section aria-labelledby="notas">
        <h2 id="notas">Notas</h2>
        @forelse ($grades as $periodLabel => $periodGrades)
            <h3>{{ $periodLabel }}</h3>
            <table>
                <thead><tr><th scope="col">Asignatura</th><th scope="col">Nota</th><th scope="col">Observación</th></tr></thead>
                <tbody>
                    @foreach ($periodGrades as $grade)
                        <tr>
                            <td>{{ $grade->courseSubject?->subject?->name }}</td>
                            <td @class(['reprobada' => ! $grade->passed()])>{{ number_format($grade->score, 1, ',', '') }}</td>
                            <td>{{ $grade->observation }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <p>Todavía no hay notas.</p>
        @endforelse
    </section>

    <section aria-labelledby="inasistencias">
        <h2 id="inasistencias">Inasistencias ({{ $absences->count() }})</h2>
        @if ($absences->isEmpty())
            <p>Sin inasistencias.</p>
        @else
            <table>
                <thead><tr><th scope="col">Fecha</th><th scope="col">Asignatura</th><th scope="col">Justificada</th></tr></thead>
                <tbody>
                    @foreach ($absences as $absence)
                        <tr>
                            <td>{{ $absence->date->format('Y-m-d') }}</td>
                            <td>{{ $absence->courseSubject?->subject?->name }}</td>
                            <td>{{ $absence->is_justified ? 'Sí' : 'No' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
