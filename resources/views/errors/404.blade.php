@extends('errors.layout')

@section('title', '404 | Página no encontrada')
@section('status-code', '404')
@section('heading', 'Página no encontrada')
@section('message', 'No encontramos la página o el recurso solicitado.')

@section('actions')
    <a href="{{ route('public.home') }}">Ir al inicio</a>
    <a class="secondary" href="{{ route('public.catalog') }}">Consultar el catálogo</a>
@endsection
