@extends('layouts.app')

@section('title', $subject->exists ? 'Editar asignatura' : 'Agregar asignatura')

@section('content')
    <div class="tarjeta">
        <h1>{{ $subject->exists ? 'Editar' : 'Agregar' }} asignatura</h1>
        <form method="POST" action="{{ $subject->exists ? route('admin.subjects.update', $subject) : route('admin.subjects.store') }}" novalidate>
            @csrf
            @if ($subject->exists) @method('PUT') @endif
            <label for="name">Nombre</label>
            <input id="name" name="name" type="text" value="{{ old('name', $subject->name) }}" required>

            <label for="teacher_id">Docente</label>
            <select id="teacher_id" name="teacher_id">
                <option value="">Sin docente</option>
                @foreach ($teachers as $teacher)
                    <option value="{{ $teacher->id }}" @selected(old('teacher_id', $subject->teacher_id) == $teacher->id)>{{ $teacher->user?->fullName() }}</option>
                @endforeach
            </select>

            <fieldset>
                <legend>Cursos donde se dicta</legend>
                @foreach ($courses as $course)
                    <label><input type="checkbox" name="courses[]" value="{{ $course->id }}" @checked(in_array($course->id, old('courses', $selected)))> {{ $course->name }}</label>
                @endforeach
            </fieldset>

            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $subject->exists ? $subject->is_active : true))> Activa</label>
            <button type="submit">Guardar</button>
        </form>
        <p><a href="{{ route('admin.subjects.index') }}">Volver</a></p>
    </div>
@endsection
