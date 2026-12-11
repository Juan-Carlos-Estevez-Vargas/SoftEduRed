@extends('layouts.app')

@section('title', 'Asignaturas')

@section('content')
    <div class="acciones">
        <h1>Asignaturas</h1>
        <a class="boton" href="{{ route('admin.subjects.create') }}" data-tour="Crea una asignatura, asígnale un docente y escoge los cursos donde se dicta." data-tour-order="1">Agregar asignatura</a>
    </div>
    <div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">
    <table>
        <thead><tr><th scope="col">Asignatura</th><th scope="col">Docente</th><th scope="col">Cursos</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            @forelse ($subjects as $subject)
                <tr>
                    <td>{{ $subject->name }} @unless ($subject->is_active) <span class="chip">Inactiva</span> @endunless</td>
                    <td>{{ $subject->teacher?->user?->fullName() ?? 'Sin docente' }}</td>
                    <td>{{ $subject->courses->pluck('name')->join(', ') ?: '—' }}</td>
                    <td class="acciones">
                        <a href="{{ route('admin.subjects.edit', $subject) }}">Editar</a>
                        <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="peligro">Eliminar</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Todavía no hay asignaturas.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    {{ $subjects->links('partials.pagination') }}
@endsection
