@extends('errors.layout')
@section('titulo', 'Página no encontrada')
@section('content')
    <div class="code">4<span>0</span>4</div>
    <h1 class="titulo">Página no encontrada</h1>
    <p class="mensaje">
        La dirección que ingresaste no existe o fue movida.<br>
        Verificá la URL o usá el panel para navegar.
    </p>
    <div class="acciones">
        <a href="/admin" class="btn btn-primary">&#8592; Ir al panel</a>
        <a href="javascript:history.back()" class="btn btn-secondary">Volver</a>
    </div>
@endsection
