const API = 'api';
let currentUser = null;
let editingId = null;
let searchTimer = null;
let charts = {};

// ---------- Tema claro/oscuro ----------
function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    el('btn-theme').textContent = theme === 'light' ? '☀️' : '🌙';
    localStorage.setItem('optistock-theme', theme);
    updateChartsTheme();
}
(function initTheme() {
    const saved = localStorage.getItem('optistock-theme') || 'dark';
    document.documentElement.setAttribute('data-theme', saved);
})();

// ---------- Helpers ----------
async function api(path, options = {}) {
    const res = await fetch(`${API}/${path}`, {
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        ...options,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || 'Ocurrió un error inesperado.');
    return data;
}

function el(id) { return document.getElementById(id); }

function showAlert(containerId, message, type = 'ok') {
    const box = el(containerId);
    box.innerHTML = `<div class="form-msg ${type}">${message}</div>`;
    if (type === 'ok') setTimeout(() => (box.innerHTML = ''), 3500);
}

function money(n) { return '$' + Number(n).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

// ---------- Auth screen ----------
el('switch-to-register').addEventListener('click', () => {
    el('form-login').classList.add('hidden');
    el('form-register').classList.remove('hidden');
    el('switch-to-register-wrap').classList.add('hidden');
    el('switch-to-login-wrap').classList.remove('hidden');
    el('auth-sub').textContent = 'Crea una cuenta para empezar';
    el('auth-msg').innerHTML = '';
});
el('switch-to-login').addEventListener('click', () => {
    el('form-register').classList.add('hidden');
    el('form-login').classList.remove('hidden');
    el('switch-to-login-wrap').classList.add('hidden');
    el('switch-to-register-wrap').classList.remove('hidden');
    el('auth-sub').textContent = 'Inicia sesión para continuar';
    el('auth-msg').innerHTML = '';
});

el('form-login').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const { user } = await api('login.php', {
            method: 'POST',
            body: JSON.stringify({
                email: el('login-email').value,
                password: el('login-password').value,
            }),
        });
        onLoggedIn(user);
    } catch (err) {
        showAlert('auth-msg', err.message, 'err');
    }
});

function dominioPermitido(email) {
    const permitidos = ['gmail.com', 'hotmail.com', 'live.com'];
    const dominio = (email.split('@')[1] || '').toLowerCase();
    return permitidos.includes(dominio);
}

function validarPasswordCliente(password, nombre, email) {
    if (password.length < 8) return 'La contraseña debe tener al menos 8 caracteres.';
    if (!/^[A-Z]/.test(password)) return 'La contraseña debe iniciar con una letra mayúscula.';
    if (!/[a-z]/.test(password)) return 'La contraseña debe incluir al menos una letra minúscula.';
    if (!/[0-9]/.test(password)) return 'La contraseña debe incluir al menos un número.';
    if (!/[^A-Za-z0-9]/.test(password)) return 'La contraseña debe incluir al menos un símbolo especial (ej. !@#$%&*).';

    const localEmail = (email.split('@')[0] || '').toLowerCase();
    const nombreLimpio = nombre.replace(/\s+/g, '').toLowerCase();
    const passLower = password.toLowerCase();
    if (nombreLimpio.length >= 3 && passLower.includes(nombreLimpio)) return 'La contraseña no debe contener tu nombre.';
    if (localEmail.length >= 3 && passLower.includes(localEmail)) return 'La contraseña no debe contener tu correo.';

    const patrones = ['12345', '123456', '1234567', '11111', '00000', 'qwerty', 'abcdef', 'password', 'contraseña'];
    if (patrones.some((p) => passLower.includes(p))) return 'Evita patrones comunes como "12345" o "qwerty".';
    if (/(012|123|234|345|456|567|678|789|987|876|765|654|543|432|321|210)/.test(password)) return 'Evita secuencias numéricas obvias.';
    if (/(.)\1\1/.test(password)) return 'No repitas el mismo carácter 3 o más veces seguidas.';

    return null;
}

el('form-register').addEventListener('submit', async (e) => {
    e.preventDefault();
    const nombre = el('reg-nombre').value;
    const email = el('reg-email').value;
    const password = el('reg-password').value;

    if (!dominioPermitido(email)) {
        showAlert('auth-msg', 'Solo se aceptan correos @gmail.com, @hotmail.com o @live.com por el momento.', 'err');
        return;
    }
    const errorPass = validarPasswordCliente(password, nombre, email);
    if (errorPass) {
        showAlert('auth-msg', errorPass, 'err');
        return;
    }

    try {
        const { user } = await api('register.php', {
            method: 'POST',
            body: JSON.stringify({ nombre, email, password }),
        });
        onLoggedIn(user);
    } catch (err) {
        showAlert('auth-msg', err.message, 'err');
    }
});

el('btn-theme').addEventListener('click', () => {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    applyTheme(current === 'dark' ? 'light' : 'dark');
});
el('btn-theme').textContent = (document.documentElement.getAttribute('data-theme') === 'light') ? '☀️' : '🌙';

el('btn-logout').addEventListener('click', async () => {
    await api('logout.php', { method: 'POST' });
    currentUser = null;
    el('app-screen').classList.add('hidden');
    el('auth-screen').classList.remove('hidden');
});

function onLoggedIn(user) {
    currentUser = user;
    el('user-name').textContent = `👤 ${user.nombre} · ${user.cargo}`;
    el('auth-screen').classList.add('hidden');
    el('app-screen').classList.remove('hidden');
    loadDashboard();
}

// ---------- Tabs ----------
document.querySelectorAll('.tab-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        const tab = btn.dataset.tab;
        el('tab-dashboard').classList.toggle('hidden', tab !== 'dashboard');
        el('tab-inventario').classList.toggle('hidden', tab !== 'inventario');
        el('tab-historial').classList.toggle('hidden', tab !== 'historial');
        if (tab === 'historial') loadCambios();
        if (tab === 'inventario') loadCelulares();
        if (tab === 'dashboard') loadDashboard();
    });
});

// ---------- Inventario ----------
async function loadCelulares() {
    const search = el('search-input').value.trim();
    const estado = el('filter-estado').value;
    const qs = new URLSearchParams();
    if (search) qs.set('search', search);
    if (estado) qs.set('estado', estado);

    try {
        const { data } = await api(`celulares.php?${qs.toString()}`);
        renderCelulares(data);
    } catch (err) {
        showAlert('alert-box', err.message, 'err');
    }
}

function renderCelulares(items) {
    el('total-count').textContent = `${items.length} registros`;
    const tbody = el('tbody-celulares');

    if (items.length === 0) {
        tbody.innerHTML = `<tr><td colspan="11"><div class="empty"><div class="ei">📱</div><h3>Sin celulares</h3><p>Agrega tu primer equipo con "+ Nuevo".</p></div></td></tr>`;
        return;
    }

    tbody.innerHTML = items.map((c) => `
        <tr>
            <td style="color:var(--t3);font-size:.78rem;">${c.id}</td>
            <td><div class="td-name">${escapeHtml(c.nombre)}</div><div class="td-sub">${escapeHtml(c.marca)} · ${escapeHtml(c.modelo)}</div></td>
            <td class="td-code">${c.imei ?? '—'}</td>
            <td>${c.capacidad_gb ? c.capacidad_gb + ' GB' : '—'}</td>
            <td>${escapeHtml(c.color ?? '—')}</td>
            <td><span class="badge ${c.estado_fisico === 'Nuevo' ? 'ok' : 'muted'}">${c.estado_fisico}</span></td>
            <td>${c.bateria_pct !== null ? c.bateria_pct + '%' : '—'}</td>
            <td class="td-price">${money(c.precio)}</td>
            <td>${stockBadge(c.stock)}</td>
            <td>${c.estado === 'Disponible' ? '<span class="badge ok">● Disponible</span>' : '<span class="badge danger">● Sin existencia</span>'}</td>
            <td>
                <div class="td-actions">
                    <button class="ic-btn" onclick="openEdit(${c.id})" title="Editar">✏️</button>
                    <button class="ic-btn del" onclick="deleteCelular(${c.id}, '${escapeHtml(c.nombre)}')" title="Eliminar">🗑</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function stockBadge(stock) {
    if (stock === 0) return `<span class="badge danger">0 uds</span>`;
    if (stock < 5) return `<span class="badge warn">${stock} uds</span>`;
    return `<span class="badge ok">${stock} uds</span>`;
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

el('search-input').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadCelulares, 350);
});
el('filter-estado').addEventListener('change', loadCelulares);

// ---------- Modal crear/editar ----------
let currentItems = [];

el('btn-new').addEventListener('click', () => openModal());
el('btn-cancel-modal').addEventListener('click', closeModal);
el('modal-overlay').addEventListener('click', (e) => { if (e.target.id === 'modal-overlay') closeModal(); });

function openModal() {
    editingId = null;
    el('modal-title').textContent = 'Nuevo celular';
    el('form-celular').reset();
    el('c-estado-fisico').value = 'Nuevo';
    el('modal-msg').innerHTML = '';
    el('modal-overlay').classList.remove('hidden');
}

async function openEdit(id) {
    try {
        const { data } = await api(`celulares.php?search=`); // refresca lista completa para tomar el registro actualizado
        const c = data.find((x) => x.id === id);
        if (!c) return;
        editingId = id;
        el('modal-title').textContent = `Editar: ${c.nombre}`;
        el('c-id').value = c.id;
        el('c-nombre').value = c.nombre;
        el('c-marca').value = c.marca;
        el('c-modelo').value = c.modelo;
        el('c-imei').value = c.imei ?? '';
        el('c-codigo').value = c.codigo_barras;
        el('c-capacidad').value = c.capacidad_gb ?? '';
        el('c-color').value = c.color ?? '';
        el('c-estado-fisico').value = c.estado_fisico;
        el('c-bateria').value = c.bateria_pct ?? '';
        el('c-precio').value = c.precio;
        el('c-stock').value = c.stock;
        el('c-cargo').value = c.cargo ?? '';
        el('modal-msg').innerHTML = '';
        el('modal-overlay').classList.remove('hidden');
    } catch (err) {
        showAlert('alert-box', err.message, 'err');
    }
}
window.openEdit = openEdit;

function closeModal() {
    el('modal-overlay').classList.add('hidden');
}

el('form-celular').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        nombre: el('c-nombre').value,
        marca: el('c-marca').value,
        modelo: el('c-modelo').value,
        imei: el('c-imei').value,
        codigo_barras: el('c-codigo').value,
        capacidad_gb: el('c-capacidad').value,
        color: el('c-color').value,
        estado_fisico: el('c-estado-fisico').value,
        bateria_pct: el('c-bateria').value,
        precio: el('c-precio').value,
        stock: el('c-stock').value,
        cargo: el('c-cargo').value,
    };

    try {
        if (editingId) {
            await api(`celulares.php?id=${editingId}`, { method: 'PUT', body: JSON.stringify(payload) });
            showAlert('alert-box', '✅ Celular actualizado correctamente.', 'ok');
        } else {
            await api('celulares.php', { method: 'POST', body: JSON.stringify(payload) });
            showAlert('alert-box', '✅ Celular creado correctamente.', 'ok');
        }
        closeModal();
        loadCelulares();
    } catch (err) {
        showAlert('modal-msg', err.message, 'err');
    }
});

async function deleteCelular(id, nombre) {
    if (!confirm(`¿Eliminar "${nombre}"? Esta acción no se puede deshacer.`)) return;
    try {
        await api(`celulares.php?id=${id}`, { method: 'DELETE' });
        showAlert('alert-box', '🗑 Celular eliminado.', 'ok');
        loadCelulares();
    } catch (err) {
        showAlert('alert-box', err.message, 'err');
    }
}
window.deleteCelular = deleteCelular;

// ---------- Historial ----------
async function loadCambios() {
    try {
        const { data } = await api('cambios.php');
        renderCambios(data);
    } catch (err) {
        el('timeline-cambios').innerHTML = `<div class="form-msg err">${err.message}</div>`;
    }
}

function renderCambios(items) {
    const box = el('timeline-cambios');
    if (items.length === 0) {
        box.innerHTML = `<div class="empty"><div class="ei">📭</div><h3>Sin actividad registrada</h3></div>`;
        return;
    }
    const icons = { creado: '✅', editado: '✏️', eliminado: '🗑' };
    box.innerHTML = items.map((c) => `
        <div class="cambio-card">
            <div class="cambio-icon">${icons[c.accion] ?? '•'}</div>
            <div class="cambio-body">
                <div class="cambio-title">${escapeHtml(c.celular_nombre)}</div>
                <div class="cambio-detalle">${escapeHtml(c.detalle)}</div>
            </div>
            <div class="cambio-meta">
                <span class="badge muted">${c.accion}</span>
                <span>👤 ${escapeHtml(c.usuario)}</span>
                <span>${new Date(c.created_at).toLocaleString('es-MX')}</span>
            </div>
        </div>
    `).join('');
}

// ---------- Dashboard ----------
function themeColors() {
    const light = document.documentElement.getAttribute('data-theme') === 'light';
    return {
        text: light ? '#4d5a7a' : '#8a9bbf',
        grid: light ? 'rgba(30,45,90,.08)' : 'rgba(99,120,180,.1)',
        palette: ['#4f7cff', '#2dd4a0', '#f5a623', '#ff5c7a', '#9b6bff', '#22c1e8', '#e88ad1'],
    };
}

async function loadDashboard() {
    el('dashboard-alert').innerHTML = '';
    try {
        const { data } = await api('celulares.php');
        renderKpis(data);
        renderCharts(data);
    } catch (err) {
        showAlert('dashboard-alert', err.message, 'err');
    }
}

function renderKpis(items) {
    const totalStock = items.reduce((s, c) => s + Number(c.stock), 0);
    const valorInventario = items.reduce((s, c) => s + Number(c.stock) * Number(c.precio), 0);
    const agotados = items.filter((c) => c.estado === 'Sin existencia').length;

    el('kpi-total').textContent = items.length;
    el('kpi-stock').textContent = totalStock;
    el('kpi-valor').textContent = money(valorInventario);
    el('kpi-agotados').textContent = agotados;
}

function renderCharts(items) {
    if (typeof Chart === 'undefined') {
        showAlert('dashboard-alert', '⚠️ No se pudo cargar Chart.js (revisa tu conexión o si algo bloquea el CDN). Refresca la página.', 'err');
        return;
    }

    const { text, grid, palette } = themeColors();
    Chart.defaults.color = text;
    Chart.defaults.font.family = "'DM Sans', sans-serif";

    // Stock por marca
    const porMarca = {};
    items.forEach((c) => { porMarca[c.marca] = (porMarca[c.marca] || 0) + Number(c.stock); });

    // Disponibilidad
    const disponibles = items.filter((c) => c.estado === 'Disponible').length;
    const agotados = items.length - disponibles;

    // Nuevo vs Usado
    const nuevos = items.filter((c) => c.estado_fisico === 'Nuevo').length;
    const usados = items.length - nuevos;

    // Top 5 por valor en inventario
    const top5 = [...items]
        .map((c) => ({ nombre: c.nombre, valor: Number(c.stock) * Number(c.precio) }))
        .sort((a, b) => b.valor - a.valor)
        .slice(0, 5);

    makeChart('chart-marca', 'bar', {
        labels: Object.keys(porMarca),
        datasets: [{ label: 'Unidades en stock', data: Object.values(porMarca), backgroundColor: palette[0], borderRadius: 6 }],
    }, { scales: { x: { grid: { display: false } }, y: { grid: { color: grid } } } });

    makeChart('chart-estado', 'doughnut', {
        labels: ['Disponible', 'Sin existencia'],
        datasets: [{ data: [disponibles, agotados], backgroundColor: [palette[1], palette[3]] }],
    });

    makeChart('chart-fisico', 'doughnut', {
        labels: ['Nuevo', 'Usado'],
        datasets: [{ data: [nuevos, usados], backgroundColor: [palette[0], palette[2]] }],
    });

    makeChart('chart-valor', 'bar', {
        labels: top5.map((t) => t.nombre),
        datasets: [{ label: 'Valor en inventario', data: top5.map((t) => t.valor), backgroundColor: palette[4], borderRadius: 6 }],
    }, { indexAxis: 'y', scales: { x: { grid: { color: grid } }, y: { grid: { display: false } } } });
}

function makeChart(canvasId, type, data, extraOptions = {}) {
    if (charts[canvasId]) charts[canvasId].destroy();
    const ctx = el(canvasId).getContext('2d');
    charts[canvasId] = new Chart(ctx, {
        type,
        data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: type === 'doughnut', position: 'bottom' } },
            ...extraOptions,
        },
    });
}

function updateChartsTheme() {
    // Si el dashboard ya está pintado, lo volvemos a dibujar con los colores del nuevo tema
    if (Object.keys(charts).length > 0 && !el('tab-dashboard').classList.contains('hidden')) {
        loadDashboard();
    }
}

// ---------- Bootstrap: ¿hay sesión activa? ----------
(async function init() {
    try {
        const { user } = await api('session.php');
        if (user) onLoggedIn(user);
    } catch (err) {
        // sin sesión, se queda en la pantalla de login
    }
})();
