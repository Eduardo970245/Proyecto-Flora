<?php
$page_title = 'Dashboard';
$active_nav = 'dashboard';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="kpi-grid" id="kpi-grid">
  <div class="kpi-card skeleton"></div>
  <div class="kpi-card skeleton"></div>
  <div class="kpi-card skeleton"></div>
  <div class="kpi-card skeleton"></div>
</div>

<div class="dash-grid">
  <div class="card">
    <div class="card-header">
      <h2>Ventas últimos 7 días</h2>
    </div>
    <canvas id="chart-ventas" height="200"></canvas>
  </div>
  <div class="card">
    <div class="card-header">
      <h2>Top 5 clientes</h2>
    </div>
    <table class="table" id="table-clientes">
      <thead><tr><th>Cliente</th><th>Pedidos</th><th class="text-right">Total</th></tr></thead>
      <tbody><tr><td colspan="3" class="text-center text-muted">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Pedidos recientes</h2>
    <a href="/florab2b/pages/pedidos.php" class="btn btn-sm">Ver todos</a>
  </div>
  <table class="table" id="table-pedidos">
    <thead>
      <tr><th>#</th><th>Cliente</th><th>Estado</th><th class="text-right">Total</th><th>Fecha</th></tr>
    </thead>
    <tbody><tr><td colspan="5" class="text-center text-muted">Cargando...</td></tr></tbody>
  </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  loadDashboard();
});

async function loadDashboard() {
  const [stats, ventas, topClientes, recientes] = await Promise.all([
    api('/florab2b/api/dashboard.php?action=estadisticas'),
    api('/florab2b/api/dashboard.php?action=ventas_semana'),
    api('/florab2b/api/dashboard.php?action=top_clientes'),
    api('/florab2b/api/dashboard.php?action=pedidos_recientes'),
  ]);

  // KPIs
  document.getElementById('kpi-grid').innerHTML = `
    <div class="kpi-card">
      <span class="kpi-label">Pedidos hoy</span>
      <span class="kpi-value">${stats.pedidos_hoy}</span>
    </div>
    <div class="kpi-card">
      <span class="kpi-label">Ventas hoy</span>
      <span class="kpi-value">${formatMoney(stats.ventas_hoy)}</span>
    </div>
    <div class="kpi-card">
      <span class="kpi-label">Ventas del mes</span>
      <span class="kpi-value">${formatMoney(stats.ventas_mes)}</span>
    </div>
    <div class="kpi-card">
      <span class="kpi-label">Pendientes</span>
      <span class="kpi-value ${stats.pendientes > 0 ? 'text-warning' : ''}">${stats.pendientes}</span>
    </div>
    <div class="kpi-card">
      <span class="kpi-label">Clientes activos</span>
      <span class="kpi-value">${stats.clientes}</span>
    </div>
    <div class="kpi-card">
      <span class="kpi-label">Alertas caducidad</span>
      <span class="kpi-value ${stats.alertas_cad > 0 ? 'text-danger' : ''}">${stats.alertas_cad}</span>
    </div>
  `;

  // Chart ventas
  drawBarChart('chart-ventas', ventas.map(v => {
    const d = new Date(v.dia + 'T00:00:00');
    return { label: d.toLocaleDateString('es-MX', {weekday:'short', day:'numeric'}), value: parseFloat(v.total) };
  }));

  // Top clientes
  const tbody1 = document.querySelector('#table-clientes tbody');
  if (topClientes.length === 0) {
    tbody1.innerHTML = '<tr><td colspan="3" class="text-center text-muted">Sin datos</td></tr>';
  } else {
    tbody1.innerHTML = topClientes.map(c => `
      <tr>
        <td><strong>${esc(c.nombre)}</strong><br><small class="text-muted">${esc(c.empresa||'')}</small></td>
        <td>${c.num_pedidos}</td>
        <td class="text-right">${formatMoney(c.total_compras)}</td>
      </tr>
    `).join('');
  }

  // Pedidos recientes
  const tbody2 = document.querySelector('#table-pedidos tbody');
  tbody2.innerHTML = recientes.map(p => `
    <tr>
      <td><a href="/florab2b/pages/pedidos.php?id=${p.id}">#${p.id}</a></td>
      <td>${esc(p.cliente)}</td>
      <td><span class="badge badge-${p.estado}">${labelEstado(p.estado)}</span></td>
      <td class="text-right">${formatMoney(p.total)}</td>
      <td class="text-muted">${formatDate(p.creado_en)}</td>
    </tr>
  `).join('');
}
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
