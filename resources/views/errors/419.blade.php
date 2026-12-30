@extends('errors.layout')

@section('title', '419 | Sesión expirada')
@section('status-code', '419')
@section('heading', 'La sesión expiró')
@section('message', 'La sesión o el token de seguridad dejó de ser válido. Recarga la página o inicia sesión nuevamente.')

@section('actions')
    <button type="button" onclick="window.location.reload()">Recargar página</button>
    <a class="secondary" href="{{ route('login') }}">Ir al inicio de sesión</a>
@endsection
