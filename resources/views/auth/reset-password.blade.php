@extends('layouts.app')

@section('inline_errors', '1')
@section('title', 'Nueva contraseña')

@section('content')
    <div class="tarjeta">
        <h1>Nueva contraseña</h1>
        <p>Usa al menos 10 caracteres, con letras y números.</p>
        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label for="email">Correo</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p id="email-error" class="error">{{ $message }}</p> @enderror

            <label for="password">Contraseña nueva</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p id="password-error" class="error">{{ $message }}</p> @enderror

            <label for="password_confirmation">Repite la contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

            <button type="submit">Guardar contraseña</button>
        </form>
    </div>
@endsection
