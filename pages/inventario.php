<?php
$page_title = 'Inventario';
$active_nav = 'inventario';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="toolbar">
  <div style="display:flex;gap:8px">
    <button class="btn <?= empty($_GET['vista']) || $_GET['vista']==='stock' ? 'btn-primary' : '' ?>" onclick="mostrarVista('stock')">Stock</button>
    <button class="btn <?= ($_GET['vista']??'')==='alertas' ? 'btn-primary' : '' ?>" onclick="mostrarVista('alertas')">Alertas</button>
    <button class="btn <?= ($_GET['vista']??'')==='productos' ? 'btn-primary' : '' ?>" onclick="mostrarVista('productos')">Catálogo</button>
  </div>
  <button class="btn btn-primary" onclick="abrirModalLote()">+ Agregar lote</button>
</div>

<!-- Vista Stock -->
<div id="vista-stock">
  <div class="card">
    <table class="table" id="tabla-stock">
      <thead>
        <tr><th>Producto</th><th>Categoría</th><th class="text-right">Stock</th><th>Unidad</th><th class="text-right">Precio</th><th>Próx. caducidad</th></tr>
      </thead>
      <tbody><tr><td colspan="6" class="text-center text-muted">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Vista Alertas -->
<div id="vista-alertas" style="display:none">
  <div class="card">
    <table class="table" id="tabla-alertas">
      <thead>
        <tr><th>Producto</th><th class="text-right">Cantidad</th><th>Caduca</th><th>Días restantes</th></tr>
      </thead>
      <tbody><tr><td colspan="4" class="text-center text-muted">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Vista Catálogo -->
<div id="vista-productos" style="display:none">
  <div class="card">
    <table class="table" id="tabla-productos">
      <thead>
        <tr><th>Producto</th><th>Categoría</th><th>Unidad</th><th class="text-right">Precio</th></tr>
      </thead>
      <tbody><tr><td colspan="4" class="text-center text-muted">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Modal nuevo lote -->
<div class="modal-overlay" id="modal-lote" style="display:none">
  <div class="modal-box">
    <div class="modal-header">
      <h3>Agregar lote al inventario</h3>
      <button class="modal-close" onclick="cerrarModalLote()">&#10005;</button>
    </div>
    <input type="hidden" id="lote-id">
    <div class="form-grid">
      <div class="form-group form-full">
        <label>Producto *</label>
        <select id="l-producto" class="form-control"><option value="">Seleccionar...</option></select>
      </div>
      <div class="form-group">
        <label>Cantidad *</label>
        <input type="number" id="l-cantidad" class="form-control" min="1" step="1" placeholder="0">
      </div>
      <div class="form-group">
        <label>Costo unitario</label>
        <input type="number" id="l-costo" class="form-control" min="0" step="0.01" placeholder="0.00">
      </div>
      <div class="form-group">
        <label>Fecha de entrada</label>
        <input type="date" id="l-entrada" class="form-control">
      </div>
      <div class="form-group">
        <label>Fecha de caducidad</label>
        <input type="date" id="l-caducidad" class="form-control">
      </div>
      <div class="form-group form-full">
        <label>Proveedor</label>
        <input type="text" id="l-proveedor" class="form-control" placeholder="Nombre del proveedor">
      </div>
      <div class="form-group form-full">
        <label>Notas</label>
        <input type="text" id="l-notas" class="form-control" placeholder="Observaciones del lote">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn" onclick="cerrarModalLote()">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarLote()">Guardar lote</button>
    </div>
  </div>
</div>

<script>
let productosLista = [];
let vistaActiva = 'stock';

document.addEventListener('DOMContentLoaded', () => {
  mostrarVista('stock');
});

function mostrarVista(v) {
  vistaActiva = v;
  ['stock','alertas','productos'].forEach(x => {
    document.getElementById('vista-' + x).style.display = x === v ? 'block' : 'none';
  });
  if (v === 'stock') cargarStock();
  if (v === 'alertas') cargarAlertas();
  if (v === 'productos') cargarProductos();
}

async function cargarStock() {
  const data = await api('/florab2b/api/inventario.php');
  const tbody = document.querySelector('#tabla-stock tbody');
  if (!data.length) { tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Sin registros</td></tr>'; return; }
  tbody.innerHTML = data.map(p => {
    const dias = p.proxima_caducidad ? diasHasta(p.proxima_caducidad) : null;
    const cadClass = dias !== null && dias <= 3 ? 'text-danger' : dias !== null && dias <= 5 ? 'text-warning' : '';
    return `<tr>
      <td><strong>${esc(p.nombre)}</strong></td>
      <td>${esc(p.categoria||'—')}</td>
      <td class="text-right"><strong>${p.stock_total}</strong></td>
      <td>${esc(p.unidad)}</td>
      <td class="text-right">${formatMoney(p.precio_unitario)}</td>
      <td class="${cadClass}">${p.proxima_caducidad ? formatDateShort(p.proxima_caducidad) + (dias !== null ? ` (${dias}d)` : '') : '—'}</td>
    </tr>`;
  }).join('');
}

async function cargarAlertas() {
  const data = await api('/florab2b/api/inventario.php?action=alertas');
  const tbody = document.querySelector('#tabla-alertas tbody');
  if (!data.length) { tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Sin alertas activas &#10003;</td></tr>'; return; }
  tbody.innerHTML = data.map(a => `
    <tr>
      <td><strong>${esc(a.producto)}</strong></td>
      <td class="text-right">${a.cantidad}</td>
      <td>${formatDateShort(a.fecha_caducidad)}</td>
      <td><span class="badge ${a.dias_restantes <= 1 ? 'badge-cancelado' : 'badge-en_preparacion'}">${a.dias_restantes} días</span></td>
    </tr>
  `).join('');
}

async function cargarProductos() {
  const data = await api('/florab2b/api/inventario.php?action=productos');
  const tbody = document.querySelector('#tabla-productos tbody');
  tbody.innerHTML = data.map(p => `
    <tr>
      <td><strong>${esc(p.nombre)}</strong><br><small class="text-muted">${esc(p.descripcion||'')}</small></td>
      <td>${esc(p.categoria||'—')}</td>
      <td>${esc(p.unidad)}</td>
      <td class="text-right">${formatMoney(p.precio_unitario)}</td>
    </tr>
  `).join('');
}

async function abrirModalLote() {
  if (!productosLista.length) {
    productosLista = await api('/florab2b/api/inventario.php?action=productos');
  }
  const sel = document.getElementById('l-producto');
  sel.innerHTML = '<option value="">Seleccionar...</option>' +
    productosLista.map(p => `<option value="${p.id}">${esc(p.nombre)}</option>`).join('');
  document.getElementById('lote-id').value = '';
  document.getElementById('l-cantidad').value = '';
  document.getElementById('l-costo').value = '';
  document.getElementById('l-proveedor').value = '';
  document.getElementById('l-notas').value = '';
  document.getElementById('l-entrada').value = new Date().toISOString().substr(0,10);
  document.getElementById('l-caducidad').value = '';
  document.getElementById('modal-lote').style.display = 'flex';
}

function cerrarModalLote() { document.getElementById('modal-lote').style.display = 'none'; }

async function guardarLote() {
  const id = document.getElementById('lote-id').value;
  const data = {
    producto_id:    document.getElementById('l-producto').value,
    cantidad:       parseFloat(document.getElementById('l-cantidad').value),
    fecha_entrada:  document.getElementById('l-entrada').value,
    fecha_caducidad: document.getElementById('l-caducidad').value || null,
    proveedor:      document.getElementById('l-proveedor').value,
    costo_unitario: parseFloat(document.getElementById('l-costo').value) || 0,
    notas:          document.getElementById('l-notas').value,
  };
  if (!data.producto_id || !data.cantidad) { alert('Producto y cantidad son requeridos'); return; }

  const url = id ? `/florab2b/api/inventario.php?id=${id}` : '/florab2b/api/inventario.php';
  const method = id ? 'PUT' : 'POST';
  const res = await api(url, method, data);
  if (res.ok) {
    cerrarModalLote();
    if (vistaActiva === 'stock') cargarStock();
  }
}

function diasHasta(fecha) {
  const hoy = new Date();
  hoy.setHours(0,0,0,0);
  const f = new Date(fecha + 'T00:00:00');
  return Math.round((f - hoy) / 86400000);
}
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
