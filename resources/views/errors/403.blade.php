@extends('errors.layout')

@section('title', '403 | Acceso no autorizado')
@section('status-code', '403')
@section('heading', 'Acceso no autorizado')
@section('message', 'No tienes permiso para acceder a este recurso.')

@section('actions')
    <a href="{{ route('public.home') }}">Ir al inicio</a>
    <a class="secondary" href="{{ route('login') }}">Iniciar sesión</a>
@endsection
