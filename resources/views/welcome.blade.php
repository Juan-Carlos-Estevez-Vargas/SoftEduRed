@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
    <div class="tarjeta">
        <h1>{{ config('app.name') }}</h1>
        <p>Notas y asistencia de la institución educativa.</p>
        <a class="boton" href="{{ route('login') }}">Ingresar</a>
    </div>
@endsection
