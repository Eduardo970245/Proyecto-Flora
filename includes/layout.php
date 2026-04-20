<?php
// includes/layout.php
// Usage: require_once __DIR__ . '/../includes/layout.php';
// Set $page_title and $active_nav before including

function check_login(): array {
    session_start();
    if (empty($_SESSION['user'])) {
        header('Location: /florab2b/login.php');
        exit;
    }
    return $_SESSION['user'];
}

$user = check_login();
$page_title = $page_title ?? 'FloraB2B';
$active_nav = $active_nav ?? '';
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> — FloraB2B</title>
<link rel="stylesheet" href="/florab2b/assets/css/main.css">
</head>
<body>
<div class="app-shell">

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <span class="logo-icon">&#127801;</span>
      <span class="logo-text">FloraB2B</span>
    </div>
    <nav class="sidebar-nav">
      <a href="/florab2b/pages/dashboard.php" class="nav-item <?= $active_nav === 'dashboard' ? 'active' : '' ?>">
        <span class="nav-icon">&#9783;</span> Dashboard
      </a>
      <a href="/florab2b/pages/pedidos.php" class="nav-item <?= $active_nav === 'pedidos' ? 'active' : '' ?>">
        <span class="nav-icon">&#128230;</span> Pedidos
      </a>
      <a href="/florab2b/pages/clientes.php" class="nav-item <?= $active_nav === 'clientes' ? 'active' : '' ?>">
        <span class="nav-icon">&#128101;</span> Clientes
      </a>
      <a href="/florab2b/pages/inventario.php" class="nav-item <?= $active_nav === 'inventario' ? 'active' : '' ?>">
        <span class="nav-icon">&#128200;</span> Inventario
      </a>
    </nav>
    <div class="sidebar-footer">
      <div class="user-chip">
        <div class="user-avatar"><?= strtoupper(substr($user['nombre'], 0, 2)) ?></div>
        <div class="user-info">
          <span class="user-name"><?= htmlspecialchars($user['nombre']) ?></span>
          <span class="user-role"><?= htmlspecialchars($user['rol']) ?></span>
        </div>
      </div>
      <button class="btn-logout" onclick="logout()">Salir</button>
    </div>
  </aside>

  <!-- Main content -->
  <div class="main-content">
    <header class="topbar">
      <button class="btn-menu" onclick="toggleSidebar()" aria-label="Menú">&#9776;</button>
      <h1 class="topbar-title"><?= htmlspecialchars($page_title) ?></h1>
      <div class="topbar-right">
        <?php if (!empty($alertas_count) && $alertas_count > 0): ?>
        <a href="/florab2b/pages/inventario.php" class="badge-alert">&#9888; <?= $alertas_count ?> alertas</a>
        <?php endif; ?>
      </div>
    </header>
    <main class="page-body">
