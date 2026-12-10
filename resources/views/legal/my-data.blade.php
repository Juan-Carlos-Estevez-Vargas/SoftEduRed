@extends('layouts.app')

@section('title', 'Mis datos')

@section('content')
<h1>Mis datos</h1>
<p>Esto es lo que {{ config('app.name') }} guarda de ti.</p>

<dl class="ficha">
    <dt>Documento</dt><dd>{{ $user->documentType?->code }} {{ $user->document_number }}</dd>
    <dt>Nombre</dt><dd>{{ $user->fullName() }}</dd>
    <dt>Género</dt><dd>{{ $user->gender?->description ?? '—' }}</dd>
    <dt>Correo</dt><dd>{{ $user->email }}</dd>
    <dt>Teléfono</dt><dd>{{ $user->phone ?? '—' }}</dd>
    <dt>Dirección</dt><dd>{{ $user->address ?? '—' }}</dd>
    <dt>Usuario</dt><dd>{{ $user->username }}</dd>
    <dt>Roles</dt><dd>{{ $user->roles->map(fn ($r) => $r->slug->label())->join(', ') }}</dd>
</dl>

<h2>Autorizaciones</h2>
<ul>
    @forelse ($user->consents->sortByDesc('accepted_at') as $consent)
        <li>{{ ['privacy' => 'Política de datos', 'terms' => 'Términos de uso', 'minors' => 'Datos de estudiantes a cargo'][$consent->document] ?? $consent->document }}, versión {{ $consent->version }}, aceptada el {{ $consent->accepted_at->format('d/m/Y H:i') }}</li>
    @empty
        <li>Sin autorizaciones guardadas.</li>
    @endforelse
</ul>

<p class="acciones" data-tour="Descarga una copia de todos tus datos en un archivo." data-tour-order="1">
    <a href="{{ route('my-data.download') }}">Descargar mis datos (JSON)</a>
</p>

<h2>Corregir o borrar</h2>
<p>
    Para corregir tus datos, borrarlos o revocar tu autorización, escribe a
    <a href="mailto:{{ $institution->email() }}">{{ $institution->email() }}</a>.
    Te respondemos en máximo 15 días hábiles.
</p>
@endsection
