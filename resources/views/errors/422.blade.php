@extends('errors.layout')

@section('title', '422 | Datos no válidos')
@section('status-code', '422')
@section('heading', 'No se pudieron procesar los datos')
@section('message', 'Revisa la información enviada e inténtalo de nuevo. No se aplicaron los cambios.')

@section('actions')
    <a href="{{ route('public.home') }}">Ir al inicio</a>
    <a class="secondary" href="{{ route('login') }}">Iniciar sesión</a>
@endsection
