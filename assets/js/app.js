// FloraB2B — app.js

// ─── API CLIENT ───────────────────────────────────────────────────────────────
async function api(url, method = 'GET', data = null) {
  const opts = {
    method,
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
  };
  if (data) opts.body = JSON.stringify(data);
  try {
    const res = await fetch(url, opts);
    const json = await res.json();
    if (!res.ok) {
      if (res.status === 401) {
        window.location.href = '/florab2b/login.php';
        return {};
      }
      showToast(json.error || 'Error en la solicitud', 'danger');
      return {};
    }
    return json;
  } catch (e) {
    showToast('Error de conexión con el servidor', 'danger');
    return {};
  }
}

// ─── AUTH ─────────────────────────────────────────────────────────────────────
async function doLogin() {
  const email    = document.getElementById('email').value.trim();
  const password = document.getElementById('password').value;
  const errEl    = document.getElementById('login-error');
  const btn      = document.getElementById('btn-login');

  if (!email || !password) {
    errEl.textContent = 'Ingresa tu correo y contraseña';
    errEl.style.display = 'block';
    return;
  }

  btn.textContent = 'Iniciando sesión...';
  btn.disabled = true;

  const res = await fetch('/florab2b/api/auth.php?action=login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
    body: JSON.stringify({ email, password }),
  });

  const data = await res.json();
  btn.textContent = 'Iniciar sesión';
  btn.disabled = false;

  if (data.ok) {
    window.location.href = '/florab2b/pages/dashboard.php';
  } else {
    errEl.textContent = data.error || 'Credenciales incorrectas';
    errEl.style.display = 'block';
  }
}

async function logout() {
  await fetch('/florab2b/api/auth.php?action=logout', {
    method: 'POST',
    credentials: 'same-origin',
  });
  window.location.href = '/florab2b/login.php';
}

// ─── SIDEBAR TOGGLE ───────────────────────────────────────────────────────────
function toggleSidebar() {
  const sb = document.getElementById('sidebar');
  if (sb) sb.classList.toggle('open');
}

// Cerrar sidebar al hacer clic fuera (móvil)
document.addEventListener('click', function(e) {
  const sb = document.getElementById('sidebar');
  if (!sb) return;
  if (sb.classList.contains('open') && !sb.contains(e.target) && !e.target.closest('.btn-menu')) {
    sb.classList.remove('open');
  }
});

// ─── FORMATTERS ───────────────────────────────────────────────────────────────
function formatMoney(amount) {
  const n = parseFloat(amount) || 0;
  return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  return d.toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

function formatDateShort(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr + (dateStr.length === 10 ? 'T00:00:00' : ''));
  return d.toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric' });
}

function esc(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function labelEstado(estado) {
  const map = {
    pendiente:      'Pendiente',
    confirmado:     'Confirmado',
    en_preparacion: 'En preparación',
    en_camino:      'En camino',
    entregado:      'Entregado',
    cancelado:      'Cancelado',
  };
  return map[estado] || estado;
}

// ─── TOAST NOTIFICATIONS ──────────────────────────────────────────────────────
function showToast(msg, type = 'success') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;top:16px;right:16px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  const colors = {
    success: 'background:#E1F5EE;color:#0F6E56;border:1px solid #9FE1CB',
    danger:  'background:#FCEBEB;color:#A32D2D;border:1px solid #F7C1C1',
    warning: 'background:#FAEEDA;color:#854F0B;border:1px solid #FAC775',
  };
  toast.style.cssText = `
    ${colors[type] || colors.success};
    padding:10px 16px;
    border-radius:8px;
    font-size:13px;
    font-weight:500;
    box-shadow:0 4px 12px rgba(0,0,0,.12);
    animation:slideIn .2s ease;
    max-width:320px;
  `;
  toast.textContent = msg;

  const style = document.createElement('style');
  style.textContent = '@keyframes slideIn{from{opacity:0;transform:translateX(20px)}to{opacity:1;transform:translateX(0)}}';
  document.head.appendChild(style);

  container.appendChild(toast);
  setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity .3s'; setTimeout(() => toast.remove(), 300); }, 3500);
}

// ─── BAR CHART (canvas, sin librería) ────────────────────────────────────────
function drawBarChart(canvasId, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  const ctx = canvas.getContext('2d');

  // Configurar tamaño
  const parent = canvas.parentElement;
  canvas.width  = parent.offsetWidth - 32;
  canvas.height = 200;

  if (!data || data.length === 0) {
    ctx.fillStyle = '#9CA3AF';
    ctx.font = '13px sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('Sin datos', canvas.width / 2, canvas.height / 2);
    return;
  }

  const W = canvas.width;
  const H = canvas.height;
  const padL = 56, padR = 16, padT = 16, padB = 40;
  const chartW = W - padL - padR;
  const chartH = H - padT - padB;

  const maxVal = Math.max(...data.map(d => d.value), 1);
  const barW   = Math.min(36, (chartW / data.length) * 0.6);
  const gap    = chartW / data.length;

  ctx.clearRect(0, 0, W, H);

  // Líneas de guía
  const steps = 4;
  ctx.strokeStyle = '#E5E7E6';
  ctx.lineWidth = 1;
  ctx.setLineDash([4, 4]);
  for (let i = 0; i <= steps; i++) {
    const y = padT + chartH - (i / steps) * chartH;
    ctx.beginPath();
    ctx.moveTo(padL, y);
    ctx.lineTo(W - padR, y);
    ctx.stroke();

    // Labels eje Y
    ctx.fillStyle = '#9CA3AF';
    ctx.font = '11px sans-serif';
    ctx.textAlign = 'right';
    const label = formatMoney((maxVal * i) / steps);
    ctx.fillText(label, padL - 6, y + 4);
  }
  ctx.setLineDash([]);

  // Barras
  data.forEach((d, i) => {
    const barH = (d.value / maxVal) * chartH;
    const x = padL + i * gap + gap / 2 - barW / 2;
    const y = padT + chartH - barH;

    // Barra principal
    ctx.fillStyle = '#1D9E75';
    roundRect(ctx, x, y, barW, barH, 4);
    ctx.fill();

    // Valor encima
    if (barH > 20) {
      ctx.fillStyle = '#0F6E56';
      ctx.font = 'bold 11px sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText('$' + Math.round(d.value / 1000) + 'k', x + barW / 2, y - 5);
    }

    // Etiqueta eje X
    ctx.fillStyle = '#6B7D6E';
    ctx.font = '11px sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(d.label, x + barW / 2, H - padB + 16);
  });
}

function roundRect(ctx, x, y, w, h, r) {
  if (h < r) r = h;
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.lineTo(x + w - r, y);
  ctx.quadraticCurveTo(x + w, y, x + w, y + r);
  ctx.lineTo(x + w, y + h);
  ctx.lineTo(x, y + h);
  ctx.lineTo(x, y + r);
  ctx.quadraticCurveTo(x, y, x + r, y);
  ctx.closePath();
}

// Redibujar chart al cambiar tamaño de ventana
let resizeTimer;
window.addEventListener('resize', () => {
  clearTimeout(resizeTimer);
  resizeTimer = setTimeout(() => {
    if (typeof loadDashboard === 'function' && document.getElementById('chart-ventas')) {
      // Solo redibujar el chart, no recargar todo
      const canvas = document.getElementById('chart-ventas');
      if (canvas && canvas._chartData) drawBarChart('chart-ventas', canvas._chartData);
    }
  }, 200);
});
