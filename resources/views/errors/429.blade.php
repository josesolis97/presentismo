@extends('errors.layout')
@section('titulo', 'Demasiadas solicitudes')
@section('content')
    <div class="code">4<span>2</span>9</div>
    <h1 class="titulo">Demasiadas solicitudes</h1>
    <p class="mensaje">
        Realizaste demasiadas acciones en poco tiempo.<br>
        Esperá unos segundos y volvé a intentarlo.
    </p>
    <div class="acciones">
        <a href="javascript:history.back()" class="btn btn-primary">&#8592; Volver</a>
        <a href="/admin" class="btn btn-secondary">Ir al panel</a>
    </div>
@endsection
