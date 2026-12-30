@extends('errors.layout')

@section('title', '500 | Error interno')
@section('status-code', '500')
@section('heading', 'Ocurrió un error interno')
@section('message', 'No pudimos completar la solicitud. Inténtalo de nuevo más tarde.')

@section('actions')
    <a href="{{ route('public.home') }}">Ir al inicio</a>
    <a class="secondary" href="{{ route('login') }}">Iniciar sesión</a>
@endsection
