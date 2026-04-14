<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mantenimiento — CAS Tecnología</title>
<link rel="icon" href="/favicon.ico" type="image/x-icon">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
html, body { height:100%; }
body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
    background: #f1f5f9;
    color: #1f2937;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 2rem;
}
.card {
    background: #fff;
    border-radius: 1.25rem;
    box-shadow: 0 8px 40px rgba(0,0,0,.12);
    padding: 3rem 2.5rem;
    max-width: 520px;
    width: 100%;
    text-align: center;
}
.logo-bar { display:flex; align-items:center; justify-content:center; gap:.6rem; margin-bottom:2rem; }
.logo-dot  { width:10px; height:10px; border-radius:50%; background:#f59e0b; }
.logo-text { font-size:.8rem; font-weight:700; letter-spacing:.12em; color:#1e3a5f; text-transform:uppercase; }
.icon      { font-size:3.5rem; margin-bottom:.75rem; }
.titulo    { font-size:1.35rem; font-weight:700; color:#1e3a5f; margin-bottom:.75rem; }
.mensaje   { font-size:.95rem; color:#6b7280; line-height:1.6; margin-bottom:2rem; }
.badge     { display:inline-block; background:#fef3c7; color:#b45309; font-size:.8rem; font-weight:600; padding:.3rem .9rem; border-radius:9999px; margin-bottom:1.5rem; }
hr.div { margin:2rem 0 1.5rem; border:none; border-top:1px solid #f3f4f6; }
.footer { font-size:.75rem; color:#9ca3af; }
</style>
</head>
<body>
<div class="card">
    <div class="logo-bar">
        <div class="logo-dot"></div>
        <span class="logo-text">CAS Tecnología y Seguridad</span>
        <div class="logo-dot"></div>
    </div>

    <div class="icon">🔧</div>
    <div class="badge">Mantenimiento programado</div>
    <h1 class="titulo">Sistema en mantenimiento</h1>
    <p class="mensaje">
        Estamos realizando tareas de mantenimiento.<br>
        Volvé a intentar en unos minutos.<br><br>
        @if(!empty($retryAfter))
            Tiempo estimado: <strong>{{ $retryAfter }} segundos</strong>
        @endif
    </p>

    <hr class="div">
    <p class="footer">Sistema de Presentismo &mdash; <?= date('Y') ?></p>
</div>
</body>
</html>
