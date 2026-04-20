<?php
$page_title = 'Clientes';
$active_nav = 'clientes';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="toolbar">
  <input type="search" id="buscar" class="form-control" placeholder="Buscar cliente, empresa..." oninput="buscarClientes(this.value)">
  <button class="btn btn-primary" onclick="abrirModal()">+ Nuevo cliente</button>
</div>

<div class="card">
  <table class="table" id="tabla-clientes">
    <thead>
      <tr><th>Nombre</th><th>Empresa</th><th>Contacto</th><th>Pedidos</th><th class="text-right">Total compras</th><th></th></tr>
    </thead>
    <tbody><tr><td colspan="6" class="text-center text-muted">Cargando...</td></tr></tbody>
  </table>
</div>

<!-- Modal cliente -->
<div class="modal-overlay" id="modal" style="display:none">
  <div class="modal-box">
    <div class="modal-header">
      <h3 id="modal-title">Nuevo cliente</h3>
      <button class="modal-close" onclick="cerrarModal()">&#10005;</button>
    </div>
    <input type="hidden" id="cliente-id">
    <div class="form-grid">
      <div class="form-group">
        <label>Nombre *</label>
        <input type="text" id="f-nombre" class="form-control" placeholder="Nombre completo">
      </div>
      <div class="form-group">
        <label>Empresa</label>
        <input type="text" id="f-empresa" class="form-control" placeholder="Nombre de la empresa">
      </div>
      <div class="form-group">
        <label>Correo</label>
        <input type="email" id="f-email" class="form-control" placeholder="correo@ejemplo.mx">
      </div>
      <div class="form-group">
        <label>Teléfono</label>
        <input type="tel" id="f-telefono" class="form-control" placeholder="55-0000-0000">
      </div>
      <div class="form-group form-full">
        <label>Dirección</label>
        <input type="text" id="f-direccion" class="form-control" placeholder="Dirección de entrega">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn" onclick="cerrarModal()">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarCliente()">Guardar</button>
    </div>
  </div>
</div>

<!-- Panel detalle -->
<div class="modal-overlay" id="panel-detalle" style="display:none">
  <div class="modal-box modal-lg">
    <div class="modal-header">
      <h3 id="detalle-titulo">Detalle del cliente</h3>
      <button class="modal-close" onclick="cerrarDetalle()">&#10005;</button>
    </div>
    <div id="detalle-body"></div>
  </div>
</div>

<script>
let clientes = [];
let buscarTimer = null;

document.addEventListener('DOMContentLoaded', () => cargarClientes());

async function cargarClientes(buscar = '') {
  const url = '/florab2b/api/clientes.php' + (buscar ? '?buscar=' + encodeURIComponent(buscar) : '');
  clientes = await api(url);
  renderTabla();
}

function buscarClientes(val) {
  clearTimeout(buscarTimer);
  buscarTimer = setTimeout(() => cargarClientes(val), 300);
}

function renderTabla() {
  const tbody = document.querySelector('#tabla-clientes tbody');
  if (!clientes.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Sin clientes</td></tr>';
    return;
  }
  tbody.innerHTML = clientes.map(c => `
    <tr>
      <td><strong>${esc(c.nombre)}</strong></td>
      <td>${esc(c.empresa||'—')}</td>
      <td>
        ${c.email ? `<a href="mailto:${esc(c.email)}">${esc(c.email)}</a><br>` : ''}
        <small>${esc(c.telefono||'')}</small>
      </td>
      <td>${c.num_pedidos}</td>
      <td class="text-right">${formatMoney(c.total_compras)}</td>
      <td class="text-right">
        <button class="btn btn-sm" onclick="verDetalle(${c.id})">Ver</button>
        <button class="btn btn-sm" onclick="editarCliente(${c.id})">Editar</button>
      </td>
    </tr>
  `).join('');
}

function abrirModal(id) {
  document.getElementById('modal-title').textContent = id ? 'Editar cliente' : 'Nuevo cliente';
  document.getElementById('cliente-id').value = id || '';
  if (!id) {
    ['nombre','empresa','email','telefono','direccion'].forEach(f => document.getElementById('f-'+f).value = '');
  }
  document.getElementById('modal').style.display = 'flex';
}

function editarCliente(id) {
  const c = clientes.find(x => x.id == id);
  if (!c) return;
  abrirModal(id);
  document.getElementById('f-nombre').value = c.nombre;
  document.getElementById('f-empresa').value = c.empresa || '';
  document.getElementById('f-email').value = c.email || '';
  document.getElementById('f-telefono').value = c.telefono || '';
  document.getElementById('f-direccion').value = c.direccion || '';
}

function cerrarModal() { document.getElementById('modal').style.display = 'none'; }
function cerrarDetalle() { document.getElementById('panel-detalle').style.display = 'none'; }

async function guardarCliente() {
  const id = document.getElementById('cliente-id').value;
  const data = {
    nombre:    document.getElementById('f-nombre').value.trim(),
    empresa:   document.getElementById('f-empresa').value.trim(),
    email:     document.getElementById('f-email').value.trim(),
    telefono:  document.getElementById('f-telefono').value.trim(),
    direccion: document.getElementById('f-direccion').value.trim(),
  };
  if (!data.nombre) { alert('El nombre es requerido'); return; }

  const url = id ? `/florab2b/api/clientes.php?id=${id}` : '/florab2b/api/clientes.php';
  const method = id ? 'PUT' : 'POST';
  const res = await api(url, method, data);
  if (res.ok) {
    cerrarModal();
    cargarClientes();
  }
}

async function verDetalle(id) {
  const c = await api('/florab2b/api/clientes.php?id=' + id);
  document.getElementById('detalle-titulo').textContent = c.nombre + (c.empresa ? ' — ' + c.empresa : '');
  document.getElementById('detalle-body').innerHTML = `
    <div class="detail-info">
      <div><span>Correo</span><strong>${esc(c.email||'—')}</strong></div>
      <div><span>Teléfono</span><strong>${esc(c.telefono||'—')}</strong></div>
      <div><span>Dirección</span><strong>${esc(c.direccion||'—')}</strong></div>
      <div><span>Alta</span><strong>${formatDate(c.creado_en)}</strong></div>
    </div>
    <h4 style="margin:1.5rem 0 .5rem">Últimos pedidos</h4>
    ${c.pedidos.length === 0 ? '<p class="text-muted">Sin pedidos</p>' : `
    <table class="table">
      <thead><tr><th>#</th><th>Estado</th><th class="text-right">Total</th><th>Fecha</th></tr></thead>
      <tbody>${c.pedidos.map(p => `
        <tr>
          <td>#${p.id}</td>
          <td><span class="badge badge-${p.estado}">${labelEstado(p.estado)}</span></td>
          <td class="text-right">${formatMoney(p.total)}</td>
          <td class="text-muted">${formatDate(p.creado_en)}</td>
        </tr>`).join('')}
      </tbody>
    </table>`}
  `;
  document.getElementById('panel-detalle').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
