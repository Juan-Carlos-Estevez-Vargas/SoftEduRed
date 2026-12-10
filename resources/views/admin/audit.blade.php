@extends('layouts.app')

@section('title', 'Auditoría')

@section('content')
<h1>Auditoría</h1>
<p>Quién hizo qué y cuándo. Las entradas se guardan {{ $retentionDays }} días y nadie las puede editar.</p>

<form method="GET" action="{{ route('admin.audit.index') }}" class="rejilla" data-tour="Filtra por acción, usuario o fechas para encontrar un evento." data-tour-order="1">
    <p>
        <label for="accion">Acción</label>
        <select id="accion" name="accion">
            <option value="">Todas</option>
            @foreach ($actions as $value => $label)
                <option value="{{ $value }}" @selected($filters['accion'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </p>
    <p><label for="usuario">Usuario</label><input id="usuario" name="usuario" type="search" maxlength="45" value="{{ $filters['usuario'] }}"></p>
    <p><label for="desde">Desde</label><input id="desde" name="desde" type="date" value="{{ $filters['desde'] }}"></p>
    <p><label for="hasta">Hasta</label><input id="hasta" name="hasta" type="date" value="{{ $filters['hasta'] }}"></p>
    <p class="acciones">
        <button type="submit">Filtrar</button>
        <a href="{{ route('admin.audit.export', array_filter($filters)) }}" data-tour="Descarga lo filtrado en CSV para revisarlo en Excel." data-tour-order="2">Exportar CSV</a>
    </p>
</form>

<div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">

<table>
    <caption>{{ $logs->total() }} eventos</caption>
    <thead><tr><th scope="col">Fecha</th><th scope="col">Usuario</th><th scope="col">Acción</th><th scope="col">Registro</th><th scope="col">Detalle</th></tr></thead>
    <tbody>
        @forelse ($logs as $log)
            <tr>
                <td>{{ $log->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $log->user?->username ?? '—' }}</td>
                <td>{{ $log->label() }}</td>
                <td>{{ $log->subjectLabel() }}</td>
                <td>@if ($log->meta)<code>{{ json_encode($log->meta, JSON_UNESCAPED_UNICODE) }}</code>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5">No hay eventos con esos filtros.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
{{ $logs->links('partials.pagination') }}
@endsection
