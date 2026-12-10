@extends('layouts.app')

@section('title', 'Boletín')

@section('content')
    <form method="GET" action="{{ route('students.report', $student) }}" class="acciones no-imprimir">
        <label for="periodo">Periodo</label>
        <select id="periodo" name="periodo">
            @foreach ($periods as $p)
                <option value="{{ $p->id }}" @selected($p->is($period))>{{ $p->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="secundario">Ver</button>
        <span>Para guardarlo en PDF usa Imprimir en el navegador.</span>
    </form>

    <article class="tarjeta ancha">
        <h1>Boletín · {{ $period->label() }}</h1>
        <p><strong>{{ $student->user?->fullName() }}</strong> · {{ $student->user?->documentType?->code }} {{ $student->user?->document_number }} · Curso {{ $student->course?->name ?? '—' }}</p>
        <table>
            <thead><tr><th scope="col">Asignatura</th><th scope="col">Nota</th><th scope="col">Resultado</th><th scope="col">Observación</th></tr></thead>
            <tbody>
                @forelse ($grades as $grade)
                    <tr>
                        <td>{{ $grade->courseSubject?->subject?->name }}</td>
                        <td>{{ number_format($grade->score, 1, ',', '') }}</td>
                        <td @class(['reprobada' => ! $grade->passed()])>{{ $grade->passed() ? 'Aprobada' : 'Reprobada' }}</td>
                        <td>{{ $grade->observation }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Sin notas en este periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($grades->isNotEmpty())
            <p>Promedio: <strong>{{ number_format($grades->avg('score'), 1, ',', '') }}</strong></p>
        @endif
        <p>Inasistencias en el periodo: {{ $absences }}</p>
    </article>
@endsection
