@extends('layouts.app')

@section('title', 'Recuperar contraseña')

@section('content')
    <div class="tarjeta">
        <h1>Recuperar contraseña</h1>
        <p>Escribe tu correo y te enviaremos un enlace para crear una contraseña nueva.</p>
        @include('partials.status')
        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf
            <label for="email">Correo</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p id="email-error" class="error">{{ $message }}</p> @enderror

            @include('partials.turnstile')
            <button type="submit">Enviar enlace</button>
        </form>
        <p><a href="{{ route('login') }}">Volver a ingresar</a></p>
    </div>
@endsection
