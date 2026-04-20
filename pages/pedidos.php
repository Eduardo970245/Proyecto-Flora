<?php
$page_title = 'Pedidos';
$active_nav = 'pedidos';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="toolbar">
  <select id="filtro-estado" class="form-control" style="max-width:180px" onchange="cargarPedidos()">
    <option value="">Todos los estados</option>
    <option value="pendiente">Pendiente</option>
    <option value="confirmado">Confirmado</option>
    <option value="en_preparacion">En preparación</option>
    <option value="en_camino">En camino</option>
    <option value="entregado">Entregado</option>
    <option value="cancelado">Cancelado</option>
  </select>
  <button class="btn btn-primary" onclick="abrirNuevoPedido()">+ Nuevo pedido</button>
</div>

<div class="card">
  <table class="table" id="tabla-pedidos">
    <thead>
      <tr><th>#</th><th>Cliente</th><th>Estado</th><th>Entrega</th><th class="text-right">Total</th><th>Fecha</th><th></th></tr>
    </thead>
    <tbody><tr><td colspan="7" class="text-center text-muted">Cargando...</td></tr></tbody>
  </table>
  <div id="pagination" class="pagination"></div>
</div>

<!-- Modal detalle pedido -->
<div class="modal-overlay" id="modal-detalle" style="display:none">
  <div class="modal-box modal-lg">
    <div class="modal-header">
      <h3 id="detalle-titulo">Pedido</h3>
      <button class="modal-close" onclick="cerrarDetalle()">&#10005;</button>
    </div>
    <div id="detalle-body"></div>
  </div>
</div>

<!-- Modal nuevo pedido -->
<div class="modal-overlay" id="modal-nuevo" style="display:none">
  <div class="modal-box modal-lg">
    <div class="modal-header">
      <h3>Nuevo pedido</h3>
      <button class="modal-close" onclick="cerrarNuevo()">&#10005;</button>
    </div>
    <div class="form-grid">
      <div class="form-group">
        <label>Cliente *</label>
        <select id="np-cliente" class="form-control"><option value="">Seleccionar...</option></select>
      </div>
      <div class="form-group">
        <label>Fecha de entrega</label>
        <input type="date" id="np-fecha" class="form-control">
      </div>
      <div class="form-group form-full">
        <label>Notas</label>
        <input type="text" id="np-notas" class="form-control" placeholder="Instrucciones especiales">
      </div>
    </div>
    <div class="items-section">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.5rem">
        <h4>Productos</h4>
        <button class="btn btn-sm" onclick="agregarItem()">+ Agregar producto</button>
      </div>
      <div id="items-list"></div>
    </div>
    <div class="order-total">
      Total estimado: <strong id="total-estimado">$0.00</strong>
    </div>
    <div class="modal-footer">
      <button class="btn" onclick="cerrarNuevo()">Cancelar</button>
      <button class="btn btn-primary" onclick="crearPedido()">Crear pedido</button>
    </div>
  </div>
</div>

<script>
let currentPage = 1;
let productos = [];
let clientes_lista = [];
let items_pedido = [];

document.addEventListener('DOMContentLoaded', () => {
  cargarPedidos();
  // Revisar si viene ?id= en la URL
  const params = new URLSearchParams(location.search);
  if (params.get('id')) verDetalle(params.get('id'));
});

async function cargarPedidos(page = 1) {
  currentPage = page;
  const estado = document.getElementById('filtro-estado').value;
  const url = `/florab2b/api/pedidos.php?page=${page}${estado ? '&estado=' + estado : ''}`;
  const res = await api(url);
  const tbody = document.querySelector('#tabla-pedidos tbody');
  if (!res.data || res.data.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Sin pedidos</td></tr>';
    document.getElementById('pagination').innerHTML = '';
    return;
  }
  tbody.innerHTML = res.data.map(p => `
    <tr>
      <td><strong>#${p.id}</strong></td>
      <td>${esc(p.cliente)}<br><small class="text-muted">${esc(p.empresa||'')}</small></td>
      <td><span class="badge badge-${p.estado}">${labelEstado(p.estado)}</span></td>
      <td class="text-muted">${p.fecha_entrega ? formatDateShort(p.fecha_entrega) : '—'}</td>
      <td class="text-right">${formatMoney(p.total)}</td>
      <td class="text-muted">${formatDate(p.creado_en)}</td>
      <td><button class="btn btn-sm" onclick="verDetalle(${p.id})">Ver</button></td>
    </tr>
  `).join('');

  // Paginación
  let pag = '';
  if (res.pages > 1) {
    for (let i = 1; i <= res.pages; i++) {
      pag += `<button class="btn btn-sm ${i === currentPage ? 'btn-primary' : ''}" onclick="cargarPedidos(${i})">${i}</button>`;
    }
  }
  document.getElementById('pagination').innerHTML = pag;
}

async function verDetalle(id) {
  const p = await api('/florab2b/api/pedidos.php?id=' + id);
  document.getElementById('detalle-titulo').textContent = `Pedido #${p.id} — ${p.cliente}`;
  const estados = ['pendiente','confirmado','en_preparacion','en_camino','entregado','cancelado'];

  document.getElementById('detalle-body').innerHTML = `
    <div class="detail-info">
      <div><span>Cliente</span><strong>${esc(p.cliente)}</strong></div>
      <div><span>Empresa</span><strong>${esc(p.empresa||'—')}</strong></div>
      <div><span>Estado</span><span class="badge badge-${p.estado}">${labelEstado(p.estado)}</span></div>
      <div><span>Operador</span><strong>${esc(p.operador)}</strong></div>
      <div><span>Entrega</span><strong>${p.fecha_entrega ? formatDateShort(p.fecha_entrega) : '—'}</strong></div>
      <div><span>Notas</span><strong>${esc(p.notas||'—')}</strong></div>
    </div>
    <h4 style="margin:1.5rem 0 .5rem">Productos</h4>
    <table class="table">
      <thead><tr><th>Producto</th><th class="text-right">Cant.</th><th class="text-right">P. unit.</th><th class="text-right">Subtotal</th></tr></thead>
      <tbody>
        ${p.items.map(i => `<tr>
          <td>${esc(i.producto)}</td>
          <td class="text-right">${i.cantidad} ${i.unidad}</td>
          <td class="text-right">${formatMoney(i.precio_unitario)}</td>
          <td class="text-right">${formatMoney(i.subtotal)}</td>
        </tr>`).join('')}
      </tbody>
      <tfoot><tr><td colspan="3" class="text-right"><strong>Total</strong></td><td class="text-right"><strong>${formatMoney(p.total)}</strong></td></tr></tfoot>
    </table>
    <div class="modal-footer" style="border-top:1px solid var(--border);padding-top:1rem;margin-top:1rem">
      <label style="font-size:13px;color:var(--text-muted)">Cambiar estado:</label>
      <select id="nuevo-estado" class="form-control" style="max-width:200px">
        ${estados.map(e => `<option value="${e}" ${e === p.estado ? 'selected' : ''}>${labelEstado(e)}</option>`).join('')}
      </select>
      <button class="btn btn-primary" onclick="cambiarEstado(${p.id})">Actualizar</button>
    </div>
  `;
  document.getElementById('modal-detalle').style.display = 'flex';
}

async function cambiarEstado(id) {
  const estado = document.getElementById('nuevo-estado').value;
  const res = await api(`/florab2b/api/pedidos.php?id=${id}`, 'PATCH', { estado });
  if (res.ok) { cerrarDetalle(); cargarPedidos(currentPage); }
}

function cerrarDetalle() { document.getElementById('modal-detalle').style.display = 'none'; }
function cerrarNuevo() { document.getElementById('modal-nuevo').style.display = 'none'; }

async function abrirNuevoPedido() {
  if (!productos.length) {
    [productos, clientes_lista] = await Promise.all([
      api('/florab2b/api/inventario.php?action=productos'),
      api('/florab2b/api/clientes.php'),
    ]);
  }
  const sel = document.getElementById('np-cliente');
  sel.innerHTML = '<option value="">Seleccionar...</option>' +
    clientes_lista.map(c => `<option value="${c.id}">${esc(c.nombre)}${c.empresa ? ' ('+esc(c.empresa)+')' : ''}</option>`).join('');
  items_pedido = [];
  renderItems();
  document.getElementById('np-notas').value = '';
  document.getElementById('np-fecha').value = '';
  document.getElementById('modal-nuevo').style.display = 'flex';
  agregarItem();
}

function agregarItem() {
  items_pedido.push({ producto_id: '', cantidad: 1 });
  renderItems();
}

function renderItems() {
  const container = document.getElementById('items-list');
  if (!items_pedido.length) { container.innerHTML = ''; updateTotal(); return; }
  container.innerHTML = items_pedido.map((item, i) => `
    <div class="item-row">
      <select class="form-control" onchange="setItemProd(${i}, this.value)" style="flex:2">
        <option value="">Seleccionar producto...</option>
        ${productos.map(p => `<option value="${p.id}" ${p.id == item.producto_id ? 'selected' : ''}>${esc(p.nombre)} — ${formatMoney(p.precio_unitario)}</option>`).join('')}
      </select>
      <input type="number" class="form-control" min="1" step="1" value="${item.cantidad}"
        onchange="setItemCant(${i}, this.value)" style="max-width:90px">
      <span class="item-price">${getItemTotal(item)}</span>
      <button class="btn btn-sm btn-danger" onclick="quitarItem(${i})">&#10005;</button>
    </div>
  `).join('');
  updateTotal();
}

function getItemTotal(item) {
  if (!item.producto_id) return '—';
  const prod = productos.find(p => p.id == item.producto_id);
  if (!prod) return '—';
  return formatMoney(item.cantidad * prod.precio_unitario);
}

function setItemProd(i, val) { items_pedido[i].producto_id = val; renderItems(); }
function setItemCant(i, val) { items_pedido[i].cantidad = parseFloat(val) || 1; renderItems(); }
function quitarItem(i) { items_pedido.splice(i, 1); renderItems(); }

function updateTotal() {
  let total = 0;
  items_pedido.forEach(item => {
    const prod = productos.find(p => p.id == item.producto_id);
    if (prod) total += item.cantidad * parseFloat(prod.precio_unitario);
  });
  document.getElementById('total-estimado').textContent = formatMoney(total);
}

async function crearPedido() {
  const cliente_id = document.getElementById('np-cliente').value;
  if (!cliente_id) { alert('Selecciona un cliente'); return; }
  const validItems = items_pedido.filter(i => i.producto_id && i.cantidad > 0);
  if (!validItems.length) { alert('Agrega al menos un producto'); return; }
  const data = {
    cliente_id: parseInt(cliente_id),
    items: validItems.map(i => ({ producto_id: parseInt(i.producto_id), cantidad: i.cantidad })),
    notas: document.getElementById('np-notas').value,
    fecha_entrega: document.getElementById('np-fecha').value || null,
  };
  const res = await api('/florab2b/api/pedidos.php', 'POST', data);
  if (res.ok) {
    cerrarNuevo();
    cargarPedidos();
    alert(`Pedido #${res.id} creado — Total: ${formatMoney(res.total)}`);
  }
}
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
