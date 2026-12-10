@extends('layouts.app')

@section('title', 'Institución')

@section('content')
<h1>Datos de la institución</h1>
<p>Aparecen en la política de datos, los términos, el pie de página y los boletines.</p>

<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <fieldset data-tour="Estos datos identifican a tu institución como responsable de los datos personales (Ley 1581)." data-tour-order="1">
        <legend>Identificación y contacto</legend>
        <div class="rejilla">
            <p><label for="name">Nombre</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $institution->name()) }}"></p>
            <p><label for="nit">NIT</label><input id="nit" name="nit" maxlength="20" value="{{ old('nit', $institution->get('nit')) }}"></p>
            <p><label for="email">Correo para datos personales</label><input id="email" name="email" type="email" required value="{{ old('email', $institution->email()) }}"></p>
            <p><label for="phone">Teléfono</label><input id="phone" name="phone" maxlength="30" value="{{ old('phone', $institution->get('phone')) }}"></p>
            <p><label for="address">Dirección</label><input id="address" name="address" maxlength="120" value="{{ old('address', $institution->get('address')) }}"></p>
            <p><label for="city">Ciudad</label><input id="city" name="city" maxlength="60" value="{{ old('city', $institution->get('city')) }}"></p>
        </div>
    </fieldset>

    <fieldset data-tour="El escudo sale en el boletín. Solo PNG o JPG de máximo 512 KB." data-tour-order="2">
        <legend>Escudo</legend>
        @if ($institution->logoPath())
            <p><img src="{{ route('institution.logo') }}" alt="Escudo actual" class="logo"></p>
            <p><input type="checkbox" id="remove_logo" name="remove_logo" value="1"> <label for="remove_logo">Quitar el escudo</label></p>
        @endif
        <p><label for="logo">Subir escudo (PNG o JPG, máximo 512 KB)</label><input id="logo" name="logo" type="file" accept="image/png,image/jpeg"></p>
    </fieldset>

    <fieldset data-tour="La escala de notas la define tu SIEE. Solo se puede cambiar antes de registrar la primera nota." data-tour-order="3">
        <legend>Escala de notas</legend>
        @if ($scaleLocked)
            <p class="estado">Ya hay notas registradas: la escala quedó fija.</p>
        @endif
        <div class="rejilla">
            <p><label for="grade_min">Nota mínima</label><input id="grade_min" name="grade_min" type="number" step="0.1" min="0" max="100" required value="{{ old('grade_min', $institution->gradeMin()) }}" @readonly($scaleLocked)></p>
            <p><label for="grade_max">Nota máxima</label><input id="grade_max" name="grade_max" type="number" step="0.1" min="0" max="100" required value="{{ old('grade_max', $institution->gradeMax()) }}" @readonly($scaleLocked)></p>
            <p><label for="grade_passing">Nota para aprobar</label><input id="grade_passing" name="grade_passing" type="number" step="0.1" min="0" max="100" required value="{{ old('grade_passing', $institution->gradePassing()) }}" @readonly($scaleLocked)></p>
        </div>
    </fieldset>

    <button type="submit">Guardar</button>
</form>
@endsection
