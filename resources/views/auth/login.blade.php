@extends('layouts.app')

@section('title', 'Ingresar')

@section('content')
    <div class="tarjeta">
        <h1>Ingresar</h1>
        @include('partials.status')
        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf
            <label for="login">Usuario o correo</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" required autofocus
                @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
            @error('login') <p id="login-error" class="error">{{ $message }}</p> @enderror

            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p id="password-error" class="error">{{ $message }}</p> @enderror

            <label><input type="checkbox" name="remember" value="1"> Recordarme en este equipo</label>

            @include('partials.turnstile')
            <button type="submit">Ingresar</button>
        </form>
        <p><a href="{{ route('password.request') }}">Olvidé mi contraseña</a></p>
    </div>
@endsection
