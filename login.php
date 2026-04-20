<?php
session_start();
if (!empty($_SESSION['user'])) {
    header('Location: /florab2b/pages/dashboard.php');
    exit;
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar sesión — FloraB2B</title>
<link rel="stylesheet" href="/florab2b/assets/css/main.css">
</head>
<body class="login-body">

<div class="login-card">
  <div class="login-logo">
    <span class="logo-icon-lg">&#127801;</span>
    <h1>FloraB2B</h1>
    <p>Sistema de administración floral</p>
  </div>

  <div id="login-error" class="alert alert-danger" style="display:none"></div>

  <div class="form-group">
    <label for="email">Correo electrónico</label>
    <input type="email" id="email" class="form-control" placeholder="admin@florab2b.mx" autocomplete="username">
  </div>
  <div class="form-group">
    <label for="password">Contraseña</label>
    <input type="password" id="password" class="form-control" placeholder="••••••••" autocomplete="current-password">
  </div>
  <button class="btn btn-primary btn-block" id="btn-login" onclick="doLogin()">
    Iniciar sesión
  </button>

  <p class="login-hint">Demo: admin@florab2b.mx / Admin1234!</p>
</div>

<script src="/florab2b/assets/js/app.js"></script>
<script>
document.getElementById('password').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') doLogin();
});
document.getElementById('email').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') document.getElementById('password').focus();
});
</script>
</body>
</html>
