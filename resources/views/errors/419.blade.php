@extends('errors.layout')
@section('titulo', 'Sesión expirada')
@section('content')
    <div class="code">4<span>1</span>9</div>
    <h1 class="titulo">Sesión expirada</h1>
    <p class="mensaje">
        Tu sesión venció o el token de seguridad es inválido.<br>
        Recargá la página e intentá nuevamente.
    </p>
    <div class="acciones">
        <a href="javascript:location.reload()" class="btn btn-primary">&#8635; Recargar página</a>
        <a href="/admin" class="btn btn-secondary">Ir al panel</a>
    </div>
@endsection
