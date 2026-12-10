@extends('layouts.app')

@section('title', ($item ? 'Editar ' : 'Agregar ').$catalog->singular)

@section('content')
    <div class="tarjeta">
        <h1>{{ $item ? 'Editar' : 'Agregar' }} {{ $catalog->singular }}</h1>
        <form method="POST" action="{{ $item ? route('admin.catalogs.update', [$catalog->slug, $item->getKey()]) : route('admin.catalogs.store', $catalog->slug) }}" novalidate>
            @csrf
            @if ($item) @method('PUT') @endif
            @foreach ($catalog->fields as $field => $meta)
                @php($value = old($field, $item?->getAttribute($field) instanceof \DateTimeInterface ? $item->getAttribute($field)->format('Y-m-d') : $item?->getAttribute($field)))
                @if ($meta['type'] === 'bool')
                    <label><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $item ? $item->getAttribute($field) : true))> {{ $meta['label'] }}</label>
                @else
                    <label for="{{ $field }}">{{ $meta['label'] }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $meta['type'] }}" value="{{ $value }}" required
                        @error($field) aria-invalid="true" @enderror>
                @endif
            @endforeach
            <button type="submit">Guardar</button>
        </form>
        <p><a href="{{ route('admin.catalogs.index', $catalog->slug) }}">Volver</a></p>
    </div>
@endsection
