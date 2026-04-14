<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Error del servidor — CAS Tecnología</title>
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
.code      { font-size:6rem; font-weight:800; line-height:1; color:#1e3a5f; margin-bottom:.5rem; letter-spacing:-.04em; }
.code span { color:#ef4444; }
.titulo    { font-size:1.35rem; font-weight:700; color:#1e3a5f; margin-bottom:.75rem; }
.mensaje   { font-size:.95rem; color:#6b7280; line-height:1.6; margin-bottom:2rem; }
.acciones  { display:flex; gap:.75rem; justify-content:center; flex-wrap:wrap; }
.btn       { display:inline-flex; align-items:center; gap:.4rem; padding:.6rem 1.4rem; border-radius:.6rem; font-size:.9rem; font-weight:600; text-decoration:none; border:none; cursor:pointer; transition:opacity .15s; }
.btn:hover { opacity:.85; }
.btn-primary   { background:#1e3a5f; color:#fff; }
.btn-secondary { background:#f1f5f9; color:#374151; border:1px solid #e5e7eb; }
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

    <div class="code">5<span>0</span>0</div>
    <h1 class="titulo">Error del servidor</h1>
    <p class="mensaje">
        Ocurrió un error inesperado en el servidor.<br>
        El equipo técnico fue notificado. Intentá de nuevo en unos minutos.
    </p>
    <div class="acciones">
        <a href="/admin" class="btn btn-primary">&#8592; Ir al panel</a>
        <a href="javascript:location.reload()" class="btn btn-secondary">&#8635; Reintentar</a>
    </div>

    <hr class="div">
    <p class="footer">Sistema de Presentismo &mdash; <?= date('Y') ?></p>
</div>
</body>
</html>
