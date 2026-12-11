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
        <header class="encabezado-institucion">
            @if ($institution->logoPath())
                <img src="{{ route('institution.logo') }}" alt="Escudo de {{ $institution->name() }}" class="logo">
            @endif
            <div>
                <strong>{{ $institution->name() }}</strong>
                @if ($institution->get('nit'))<br>NIT {{ $institution->get('nit') }}@endif
                @if ($institution->get('city'))<br>{{ $institution->get('city') }}@endif
            </div>
        </header>
        <h1>Boletín · {{ $period->label() }}</h1>
        <p><strong>{{ $student->user?->fullName() }}</strong> · {{ $student->user?->documentType?->code }} {{ $student->user?->document_number }} · Curso {{ $student->course?->name ?? '—' }}</p>
        <div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">
        <table>
            <thead><tr><th scope="col">Asignatura</th><th scope="col">Nota</th><th scope="col">Resultado</th><th scope="col">Observación</th></tr></thead>
            <tbody>
                @forelse ($grades as $grade)
                    <tr>
                        <td>{{ $grade->courseSubject?->subject?->name }}</td>
                        <td>{{ $institution->formatScore($grade->score) }}</td>
                        <td @class(['reprobada' => ! $grade->passed()])>{{ $grade->passed() ? 'Aprobada' : 'Reprobada' }}</td>
                        <td>{{ $grade->observation }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Sin notas en este periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        @if ($grades->isNotEmpty())
            <p>Promedio: <strong>{{ $institution->formatScore((float) $grades->avg('score')) }}</strong></p>
        @endif
        <p>Inasistencias en el periodo: {{ $absences }}</p>
    </article>
@endsection
