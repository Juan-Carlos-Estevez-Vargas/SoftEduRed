@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1>{{ $title }}</h1>
    <p>Escoge la asignatura y el curso.</p>
    <ul>
        @forelse ($courseSubjects as $cs)
            <li><a href="{{ route($route, $cs) }}">{{ $cs->label() }}</a></li>
        @empty
            <li>No tienes asignaturas asignadas.</li>
        @endforelse
    </ul>
@endsection
