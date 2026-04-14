@extends('errors.layout')
@section('titulo', 'Acceso denegado')
@section('content')
    <div class="code">4<span>0</span>3</div>
    <h1 class="titulo">Sin permiso</h1>
    <p class="mensaje">
        No tenés autorización para acceder a esta sección.<br>
        Si creés que es un error, contactá al administrador del sistema.
    </p>
    @if(config('app.debug') && !empty($exception?->getMessage()))
        <p class="debug-msg">{{ $exception->getMessage() }}</p>
    @endif
    <div class="acciones">
        <a href="/admin" class="btn btn-primary">&#8592; Ir al panel</a>
        <a href="javascript:history.back()" class="btn btn-secondary">Volver</a>
    </div>
@endsection
