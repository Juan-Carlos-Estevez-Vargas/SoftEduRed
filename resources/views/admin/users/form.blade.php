@extends('layouts.app')

@section('title', $user->exists ? 'Editar usuario' : 'Agregar usuario')

@section('content')
    <div class="tarjeta ancha">
        <h1>{{ $user->exists ? 'Editar '.$user->fullName() : 'Agregar usuario' }}</h1>
        @unless ($user->exists)
            <p>La persona recibirá un correo para crear su propia contraseña.</p>
        @endunless
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" novalidate>
            @csrf
            @if ($user->exists) @method('PUT') @endif
            <div class="rejilla">
                <div>
                    <label for="document_type_id">Tipo de documento</label>
                    <select id="document_type_id" name="document_type_id" required>
                        @foreach ($documentTypes as $type)
                            <option value="{{ $type->id }}" @selected(old('document_type_id', $user->document_type_id) == $type->id)>{{ $type->code }} · {{ $type->description }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="document_number">Número de documento</label>
                    <input id="document_number" name="document_number" type="text" value="{{ old('document_number', $user->document_number) }}" required>
                </div>
                <div><label for="first_name">Primer nombre</label><input id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name) }}" required></div>
                <div><label for="second_name">Segundo nombre</label><input id="second_name" name="second_name" type="text" value="{{ old('second_name', $user->second_name) }}"></div>
                <div><label for="surname">Primer apellido</label><input id="surname" name="surname" type="text" value="{{ old('surname', $user->surname) }}" required></div>
                <div><label for="second_surname">Segundo apellido</label><input id="second_surname" name="second_surname" type="text" value="{{ old('second_surname', $user->second_surname) }}"></div>
                <div>
                    <label for="gender_id">Género</label>
                    <select id="gender_id" name="gender_id">
                        <option value="">Sin indicar</option>
                        @foreach ($genders as $gender)
                            <option value="{{ $gender->id }}" @selected(old('gender_id', $user->gender_id) == $gender->id)>{{ $gender->description }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label for="phone">Teléfono</label><input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}"></div>
                <div><label for="address">Dirección</label><input id="address" name="address" type="text" value="{{ old('address', $user->address) }}"></div>
                <div><label for="email">Correo</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required></div>
                <div><label for="username">Usuario</label><input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" required></div>
            </div>

            @unless ($user->exists)
                <label for="role">Rol</label>
                <select id="role" name="role" required>
                    @foreach ($roles as $r)
                        <option value="{{ $r->value }}" @selected(old('role') === $r->value)>{{ $r->label() }}</option>
                    @endforeach
                </select>
            @endunless

            @if (! $user->exists || $user->attendant)
                <fieldset>
                    <legend>Solo para acudientes</legend>
                    <label for="relationship_id">Parentesco con el estudiante</label>
                    <select id="relationship_id" name="relationship_id">
                        @foreach ($relationships as $relationship)
                            <option value="{{ $relationship->id }}" @selected(old('relationship_id', $user->attendant?->relationship_id) == $relationship->id)>{{ $relationship->description }}</option>
                        @endforeach
                    </select>
                </fieldset>
            @endif

            @if (! $user->exists || $user->student)
                <fieldset>
                    <legend>Solo para estudiantes</legend>
                    <label for="attendant_id">Acudiente</label>
                    <select id="attendant_id" name="attendant_id">
                        <option value="">Selecciona</option>
                        @foreach ($attendants as $attendant)
                            <option value="{{ $attendant->id }}" @selected(old('attendant_id', $user->student?->attendant_id) == $attendant->id)>{{ $attendant->user?->fullName() }}</option>
                        @endforeach
                    </select>
                    <label for="course_id">Curso</label>
                    <select id="course_id" name="course_id">
                        <option value="">Sin curso</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected(old('course_id', $user->student?->course_id) == $course->id)>{{ $course->name }}</option>
                        @endforeach
                    </select>
                </fieldset>
            @endif

            @if ($user->exists)
                <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Cuenta activa</label>
            @endif
            <button type="submit">Guardar</button>
        </form>
        <p><a href="{{ route('admin.users.index') }}">Volver</a></p>
    </div>
@endsection
