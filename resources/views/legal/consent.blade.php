@extends('layouts.app')

@section('title', 'Autorización de datos')
@section('inline_errors', '1')

@section('content')
<h1>Antes de continuar</h1>
<p>Para usar {{ config('app.name') }} necesitamos tu autorización. Lee los documentos y marca cada casilla.</p>

<form method="POST" action="{{ route('consent.store') }}">
    @csrf
    <fieldset>
        <legend>Autorizaciones</legend>
        @foreach ($pending as $document)
            <p>
                <input type="checkbox" id="accept-{{ $document }}" name="accept[{{ $document }}]" value="1"
                       @error("accept.$document") aria-invalid="true" aria-describedby="error-{{ $document }}" @enderror>
                <label for="accept-{{ $document }}">
                    @switch($document)
                        @case('privacy')
                            Autorizo a {{ config('legal.controller.name') }} a tratar mis datos personales según la
                            <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">política de tratamiento de datos</a>.
                            @break
                        @case('terms')
                            Acepto los <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">términos de uso</a>.
                            @break
                        @case('minors')
                            Como acudiente, autorizo el tratamiento de los datos de los estudiantes a mi cargo, solo para fines educativos.
                            @break
                    @endswitch
                    <small>(versión {{ $versions[$document] }})</small>
                </label>
                @error("accept.$document")<span class="error" id="error-{{ $document }}">{{ $message }}</span>@enderror
            </p>
        @endforeach
    </fieldset>
    <button type="submit">Aceptar y continuar</button>
</form>

<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="secundario">No acepto, salir</button>
</form>
@endsection
