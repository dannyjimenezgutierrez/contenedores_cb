/**
 * COMPASS BANK & TRUST - MÓDULOS PRINCIPAL, USUARIOS, SERVIDORES Y AUDITORÍA
 */
let mainTableInstance = null;
let serversTableInstance = null;
let auditTableInstance = null;

let appState = {
    stats: {},
    usuarios: [],
    servidores: [],
    contenedores: [],
    historial: [],
    roles: [],
    ambientes: [],
    pendingDelete: null,
    viewingItem: null,
    activeSection: 'dashboard'
};

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initNavigation();
    initMatrixBackground();
    initSearch();
    loadDashboardData(false);
});

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function hasRole(...allowed) {
    const roles = Array.isArray(window.CURRENT_SESSION?.roles) ? window.CURRENT_SESSION.roles : [];
    return roles.some(r => allowed.includes(r));
}

function adjustActiveTable() {
    const tbl = getActiveTable();
    if (tbl) {
        tbl.columns.adjust().draw(false);
    }
}

// --- SIDEBAR LOGIC ---
function initSidebar() {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');

    if (toggle && sidebar) {
        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (window.innerWidth <= 1024) {
                sidebar.classList.toggle('mobile-open');
            } else {
                sidebar.classList.toggle('collapsed');
            }
            setTimeout(adjustActiveTable, 250);
        });

        const resizeObserver = new ResizeObserver(() => adjustActiveTable());
        resizeObserver.observe(sidebar);
    }

    window.addEventListener('resize', () => adjustActiveTable());

    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 1024 &&
            sidebar &&
            sidebar.classList.contains('mobile-open') &&
            !sidebar.contains(e.target) &&
            toggle &&
            !toggle.contains(e.target)) {
            sidebar.classList.remove('mobile-open');
        }
    });
}

// --- NAVIGATION LOGIC ---
const SECTION_LABELS = {
    dashboard: 'PRINCIPAL',
    usuarios: 'USUARIOS',
    servidores: 'SERVIDORES',
    auditoria: 'AUDITORÍA'
};

window.goToSection = (targetSec) => {
    const navItems = document.querySelectorAll('.nav-item[data-section]');
    const sections = document.querySelectorAll('.section');
    const bcCurrent = document.getElementById('bcCurrent');

    appState.activeSection = targetSec;

    navItems.forEach(i => {
        i.classList.toggle('active', i.getAttribute('data-section') === targetSec);
    });

    sections.forEach(sec => {
        sec.classList.toggle('active', sec.id === `sec-${targetSec}`);
    });

    if (bcCurrent) {
        bcCurrent.textContent = SECTION_LABELS[targetSec] || targetSec.toUpperCase();
    }

    const globalSearch = document.getElementById('globalSearch');
    if (globalSearch) globalSearch.value = '';

    setTimeout(adjustActiveTable, 50);

    const sidebar = document.getElementById('sidebar');
    if (sidebar && window.innerWidth <= 1024) {
        sidebar.classList.remove('mobile-open');
    }
};

function initNavigation() {
    const navItems = document.querySelectorAll('.nav-item[data-section]');
    navItems.forEach(item => {
        item.addEventListener('click', (e) => {
            if (item.classList.contains('nav-logout')) return;
            e.preventDefault();
            window.goToSection(item.getAttribute('data-section'));
        });
    });
}

function getActiveTable() {
    switch (appState.activeSection) {
        case 'usuarios': return mainTableInstance;
        case 'servidores': return serversTableInstance;
        case 'auditoria': return auditTableInstance;
        default: return null;
    }
}

// --- LOAD MYSQL DATA ---
async function loadDashboardData(notify) {
    try {
        const res = await fetch('../api/dashboard.php', {
            headers: { Accept: 'application/json' }
        });

        if (res.status === 401) {
            window.location.href = '../Login/index.html';
            return;
        }

        const data = await res.json();

        if (!res.ok || !data.ok) {
            showToast(data.error || 'Error al cargar datos de MySQL.');
            return;
        }

        appState.stats = data.stats || {};
        appState.usuarios = data.usuarios || [];
        appState.servidores = data.servidores || [];
        appState.contenedores = data.contenedores || [];
        appState.historial = data.historial || [];
        appState.roles = data.roles || [];
        appState.ambientes = data.ambientes || [];

        updateStatsUI();
        renderPrincipalOverview();
        populateSelects();
        renderUsersTable();
        renderServersTable();
        renderAuditTable();

        if (notify) {
            showToast('Datos sincronizados desde MySQL (compass_bank).');
        }

    } catch {
        showToast('Error de conexión con ../api/dashboard.php');
    }
}

function animateCounter(el, target) {
    if (!el) return;

    const duration = 600;
    const startVal = parseInt(el.textContent.replace(/,/g, ''), 10) || 0;
    let startTime = null;

    const step = (timestamp) => {
        if (!startTime) startTime = timestamp;

        const progress = Math.min((timestamp - startTime) / duration, 1);
        const current = Math.floor(progress * (target - startVal) + startVal);

        el.textContent = current.toLocaleString();

        if (progress < 1) window.requestAnimationFrame(step);
    };

    window.requestAnimationFrame(step);
}

function updateStatsUI() {
    const s = appState.stats;

    animateCounter(document.getElementById('statUsuarios'), Number(s.usuarios_activos || 0));
    animateCounter(document.getElementById('statServidores'), Number(s.servidores_activos || 0));
    animateCounter(document.getElementById('statContenedores'), Number(s.contenedores_total || 0));
    animateCounter(document.getElementById('statOperaciones'), Number(s.operaciones_total || 0));

    document.getElementById('statUsuariosSub').textContent = `${s.usuarios_total || 0} registrados`;
    document.getElementById('statServidoresSub').textContent = `${s.servidores_total || 0} totales`;
    document.getElementById('statContenedoresSub').textContent = `${s.contenedores_ejecutando || 0} ejecutando`;

    document.getElementById('badgeUsuarios').textContent = s.usuarios_total || 0;
    document.getElementById('badgeServidores').textContent = s.servidores_total || 0;
}

function renderPrincipalOverview() {
    const envContainer = document.getElementById('envSummaryList');

    if (envContainer) {
        envContainer.innerHTML = appState.ambientes.map(amb => {
            const srvs = appState.servidores.filter(
                s => Number(s.id_ambiente) === Number(amb.id_ambiente)
            );

            const activos = srvs.filter(s => s.estado === 'ACTIVO').length;
            const mant = srvs.filter(s => s.estado === 'MANTENIMIENTO').length;
            const inact = srvs.filter(s => s.estado === 'INACTIVO').length;

            return `
                <div class="env-summary-card">
                    <div class="env-summary-top">
                        <span class="badge badge-${escapeHtml(String(amb.nombre).toLowerCase())}">
                            ${escapeHtml(amb.nombre)}
                        </span>
                        <span class="font-mono text-small text-green">
                            ${srvs.length} servidores
                        </span>
                    </div>
                    <div class="env-summary-stats">
                        <span>ACTIVOS: <strong class="text-green">${activos}</strong></span>
                        <span>MANTENIMIENTO: <strong style="color:var(--neon-yellow)">${mant}</strong></span>
                        <span>INACTIVOS: <strong class="text-red">${inact}</strong></span>
                    </div>
                </div>
            `;
        }).join('') || '<div class="env-summary-card">Sin ambientes registrados.</div>';
    }

    const recentBody = document.getElementById('recentAuditBody');

    if (recentBody) {
        const latest = appState.historial.slice(0, 5);

        recentBody.innerHTML = latest.length
            ? latest.map(ev => `
                <tr>
                    <td><span class="font-bold text-green">${escapeHtml(ev.usuario)}</span></td>
                    <td><span class="font-mono text-small">${escapeHtml(ev.accion)}</span></td>
                    <td>
                        <span class="status-indicator status-${escapeHtml(String(ev.resultado).toLowerCase())}">
                            ${escapeHtml(ev.resultado)}
                        </span>
                    </td>
                    <td><span class="font-mono text-small">${escapeHtml(ev.fecha_operacion)}</span></td>
                </tr>
            `).join('')
            : '<tr><td colspan="4">Sin eventos recientes.</td></tr>';
    }
}

function populateSelects() {
    const rolSelect = document.getElementById('fRol');

    if (rolSelect) {
        rolSelect.innerHTML = appState.roles
            .map(r => `<option value="${r.id_rol}">${escapeHtml(r.nombre)}</option>`)
            .join('');
    }

    const ambSelect = document.getElementById('sAmbiente');

    if (ambSelect) {
        ambSelect.innerHTML = appState.ambientes
            .map(a => `<option value="${a.id_ambiente}">${escapeHtml(a.nombre)}</option>`)
            .join('');
    }
}

function getDataTablesLang() {
    return {
        url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
    };
}
function renderUsersTable() {
    const isAdmin = hasRole('ADMINISTRADOR');

    if (mainTableInstance) {
        mainTableInstance.clear().rows.add(appState.usuarios).draw(false);
        return;
    }

    mainTableInstance = $('#mainTable').DataTable({
        data: appState.usuarios,
        columns: [
            {
                data: 'id',
                render: d => `<span class="font-mono">#${escapeHtml(d)}</span>`
            },
            {
                data: 'usuario',
                render: d => `<span class="font-bold text-green">${escapeHtml(d)}</span>`
            },
            {
                data: null,
                render: (d, t, r) => escapeHtml(`${r.nombre} ${r.apellido}`)
            },
            {
                data: 'correo',
                render: d => escapeHtml(d)
            },
            {
                data: 'rol',
                render: d => `<span class="badge badge-${escapeHtml(String(d).split(',')[0].trim().toLowerCase())}">${escapeHtml(d)}</span>`
            },
            {
                data: 'estado',
                render: d => `<span class="status-indicator status-${escapeHtml(String(d).toLowerCase())}">${escapeHtml(d)}</span>`
            },
            {
                data: 'ultimo_acceso',
                render: d => `<span class="font-mono text-small">${escapeHtml(d || 'Nunca')}</span>`
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: (d, t, row) => {
                    const adminButtons = isAdmin ? `
                        <button class="btn btn-outline btn-sm"
                                title="Editar"
                                onclick="editRecord(${Number(row.id)})">
                            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M12.146.146a.5.5 0 01.708 0l3 3a.5.5 0 010 .708l-10 10a.5.5 0 01-.168.11l-5 2a.5.5 0 01-.65-.65l2-5a.5.5 0 01.11-.168l10-10zM11.207 2.5L13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5z"/>
                            </svg>
                        </button>

                        <button class="btn btn-outline btn-sm btn-outline-red"
                                title="Eliminar"
                                onclick="deleteRecord('usuario', ${Number(row.id)}, '${escapeHtml(row.usuario)}')">
                            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M5.5 5.5A.5.5 0 016 6v6a.5.5 0 01-1 0V6a.5.5 0 01.5-.5zm2.5 0a.5.5 0 01.5.5v6a.5.5 0 01-1 0V6a.5.5 0 01.5-.5zm3 .5a.5.5 0 00-1 0v6a.5.5 0 001 0V6z"/>
                                <path fill-rule="evenodd" d="M14.5 3a1 1 0 01-1 1H13v9a2 2 0 01-2 2H5a2 2 0 01-2-2V4h-.5a1 1 0 01-1-1V2a1 1 0 011-1H6a1 1 0 011-1h2a1 1 0 011 1h3.5a1 1 0 011 1v1z"/>
                            </svg>
                        </button>
                    ` : '';

                    return `
                        <div class="row-actions">
                            <button class="btn btn-outline btn-sm"
                                    title="Ver"
                                    onclick="viewRecord(${Number(row.id)})">
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M10.5 8a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                                    <path d="M0 8s3-5.5 8-5.5S16 8 16 8s-3 5.5-8 5.5S0 8 0 8zm8 3.5a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/>
                                </svg>
                            </button>
                            ${adminButtons}
                        </div>
                    `;
                }
            }
        ],
        language: getDataTablesLang(),
        pageLength: 6,
        dom: '<"top"f>rt<"bottom"ip><"clear">',
        drawCallback: function () {
            const countEl = document.getElementById('tableCount');

            if (countEl && mainTableInstance) {
                countEl.textContent = `${mainTableInstance.page.info().recordsTotal} registros`;
            }
        }
    });
}

function renderServersTable() {
    const canManage = hasRole('ADMINISTRADOR', 'OPERADOR');

    if (serversTableInstance) {
        serversTableInstance.clear().rows.add(appState.servidores).draw(false);
        return;
    }

    serversTableInstance = $('#serversTable').DataTable({
        data: appState.servidores,
        columns: [
            {
                data: 'id',
                render: d => `<span class="font-mono">#${escapeHtml(d)}</span>`
            },
            {
                data: 'ambiente',
                render: d => `<span class="badge badge-${escapeHtml(String(d).toLowerCase())}">${escapeHtml(d)}</span>`
            },
            {
                data: 'nombre',
                render: d => `<span class="font-bold text-green">${escapeHtml(d)}</span>`
            },
            {
                data: 'direccion_ip',
                render: d => `<span class="font-mono">${escapeHtml(d)}</span>`
            },
            {
                data: null,
                render: (d, t, r) => `<span class="font-mono text-small">${escapeHtml(r.usuario_ssh)}:${escapeHtml(r.puerto_ssh)} (${escapeHtml(r.metodo_autenticacion)})</span>`
            },
            {
                data: 'total_contenedores',
                render: d => `<span class="font-mono">${escapeHtml(d)}</span>`
            },
            {
                data: 'estado',
                render: d => `<span class="status-indicator status-${escapeHtml(String(d).toLowerCase())}">${escapeHtml(d)}</span>`
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: (d, t, row) => {
                    const editBtns = canManage ? `
                        <button class="btn btn-outline btn-sm"
                                title="Editar"
                                onclick="editServer(${Number(row.id)})">
                            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M12.146.146a.5.5 0 01.708 0l3 3a.5.5 0 010 .708l-10 10a.5.5 0 01-.168.11l-5 2a.5.5 0 01-.65-.65l2-5a.5.5 0 01.11-.168l10-10z"/>
                            </svg>
                        </button>

                        <button class="btn btn-outline btn-sm btn-outline-red"
                                title="Eliminar"
                                onclick="deleteRecord('servidor', ${Number(row.id)}, '${escapeHtml(row.nombre)}')">
                            <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                <path fill-rule="evenodd" d="M14.5 3a1 1 0 01-1 1H13v9a2 2 0 01-2 2H5a2 2 0 01-2-2V4h-.5a1 1 0 01-1-1V2a1 1 0 011-1H6a1 1 0 011-1h2a1 1 0 011 1h3.5a1 1 0 011 1v1z"/>
                            </svg>
                        </button>
                    ` : '';

                    return `
                        <div class="row-actions">
                            <button class="btn btn-outline btn-sm"
                                    title="Ver"
                                    onclick="viewServer(${Number(row.id)})">
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M10.5 8a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"/>
                                    <path d="M0 8s3-5.5 8-5.5S16 8 16 8s-3 5.5-8 5.5S0 8 0 8z"/>
                                </svg>
                            </button>
                            ${editBtns}
                        </div>
                    `;
                }
            }
        ],
        language: getDataTablesLang(),
        pageLength: 6,
        dom: '<"top"f>rt<"bottom"ip><"clear">',
        drawCallback: function () {
            const el = document.getElementById('serversCount');

            if (el && serversTableInstance) {
                el.textContent = `${serversTableInstance.page.info().recordsTotal} registros`;
            }
        }
    });
}

function renderAuditTable() {
    if (auditTableInstance) {
        auditTableInstance.clear().rows.add(appState.historial).draw(false);
        return;
    }

    auditTableInstance = $('#auditTable').DataTable({
        data: appState.historial,
        order: [[0, 'desc']],
        columns: [
            {
                data: 'id',
                render: d => `<span class="font-mono">#${escapeHtml(d)}</span>`
            },
            {
                data: 'fecha_operacion',
                render: d => `<span class="font-mono text-small">${escapeHtml(d)}</span>`
            },
            {
                data: 'usuario',
                render: d => `<span class="font-bold text-green">${escapeHtml(d)}</span>`
            },
            {
                data: 'accion',
                render: d => `<span class="font-mono">${escapeHtml(d)}</span>`
            },
            {
                data: 'descripcion',
                render: d => escapeHtml(d || '')
            },
            {
                data: 'resultado',
                render: d => `<span class="status-indicator status-${escapeHtml(String(d).toLowerCase())}">${escapeHtml(d)}</span>`
            },
            {
                data: 'direccion_origen',
                render: d => `<span class="font-mono text-small">${escapeHtml(d || '-')}</span>`
            }
        ],
        language: getDataTablesLang(),
        pageLength: 6,
        dom: '<"top"f>rt<"bottom"ip><"clear">',
        drawCallback: function () {
            const el = document.getElementById('auditCount');

            if (el && auditTableInstance) {
                el.textContent = `${auditTableInstance.page.info().recordsTotal} registros`;
            }
        }
    });
}

// --- MATRIX BACKGROUND EFFECT ---
function initMatrixBackground() {
    const canvas = document.createElement('canvas');
    canvas.id = 'matrixCanvas';

    Object.assign(canvas.style, {
        position: 'fixed',
        top: '0',
        left: '0',
        width: '100vw',
        height: '100vh',
        zIndex: '-1',
        opacity: '0.15',
        pointerEvents: 'none'
    });

    document.body.appendChild(canvas);

    const ctx = canvas.getContext('2d');
    let width = canvas.width = window.innerWidth;
    let height = canvas.height = window.innerHeight;

    const chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789$+-*/=%\"'#&_(),.;:?!\\|{}<>[]";
    const fontSize = 16;
    let columns = Math.floor(width / fontSize);
    const drops = new Array(columns).fill(1);

    function draw() {
        ctx.fillStyle = 'rgba(0, 0, 0, 0.05)';
        ctx.fillRect(0, 0, width, height);

        ctx.fillStyle = '#00ff41';
        ctx.font = fontSize + 'px monospace';

        for (let i = 0; i < drops.length; i++) {
            const text = chars.charAt(Math.floor(Math.random() * chars.length));
            ctx.fillText(text, i * fontSize, drops[i] * fontSize);

            if (drops[i] * fontSize > height && Math.random() > 0.975) {
                drops[i] = 0;
            }

            drops[i]++;
        }
    }

    let interval = setInterval(draw, 33);

    window.addEventListener('resize', () => {
        clearInterval(interval);

        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;

        columns = Math.floor(width / fontSize);
        drops.length = 0;

        for (let i = 0; i < columns; i++) {
            drops[i] = 1;
        }

        interval = setInterval(draw, 33);
    });
}

// --- GLOBAL & MODULE SEARCH ---
function initSearch() {
    const globalSearch = document.getElementById('globalSearch');
    const usersSearch = document.getElementById('usersSearch');
    const serversSearch = document.getElementById('serversSearch');
    const auditSearch = document.getElementById('auditSearch');

    if (globalSearch) {
        globalSearch.addEventListener('input', (e) => {
            const val = e.target.value;
            const tbl = getActiveTable();

            if (tbl) tbl.search(val).draw();
        });
    }

    if (usersSearch) {
        usersSearch.addEventListener('input', (e) => {
            if (mainTableInstance) {
                mainTableInstance.search(e.target.value).draw();
            }
        });
    }

    if (serversSearch) {
        serversSearch.addEventListener('input', (e) => {
            if (serversTableInstance) {
                serversTableInstance.search(e.target.value).draw();
            }
        });
    }

    if (auditSearch) {
        auditSearch.addEventListener('input', (e) => {
            if (auditTableInstance) {
                auditTableInstance.search(e.target.value).draw();
            }
        });
    }
}

// ============================================================
// MODALES - APERTURA Y CIERRE CON ANIMACIONES ORIGINALES
// Mantiene las transiciones CSS existentes (.modal-overlay.show)
// ============================================================

window.showModal = (id) => {
    const modal = document.getElementById(id);

    if (!modal) {
        console.error(`No se encontró el modal: ${id}`);
        return;
    }

    clearTimeout(modal._closeTimer);

    modal.style.display = 'flex';
    modal.offsetWidth;
    modal.classList.add('show');
};

window.closeModal = (id) => {
    const modal = document.getElementById(id);

    if (!modal) return;

    modal.classList.remove('show');
    clearTimeout(modal._closeTimer);

    modal._closeTimer = setTimeout(() => {
        if (!modal.classList.contains('show')) {
            modal.style.display = 'none';
        }
    }, 400);
};

window.closeOnOverlay = (e, id) => {
    if (e.target.id === id) {
        window.closeModal(id);
    }
};

window.showAlert = (msg) => {
    const el = document.getElementById('alertMessage');

    if (el) {
        el.textContent = msg;
    }

    window.showModal('modalAlert');
};

window.closeAlert = () => {
    window.closeModal('modalAlert');
};
// --- CRUD USUARIOS ---

window.openCreateUserModal = () => {
    document.getElementById('editId').value = '';
    document.getElementById('formCreate').reset();
    document.getElementById('modalCreateTitle').textContent = 'NUEVO_USUARIO.exe';
    document.getElementById('fPasswordLabel').textContent = '> CONTRASEÑA';
    document.getElementById('fPassword').placeholder = 'Mínimo 6 caracteres';

    showModal('modalCreate');
};

window.editRecord = (id) => {
    const record = appState.usuarios.find(r => Number(r.id) === Number(id));

    if (!record) return;

    document.getElementById('editId').value = record.id;
    document.getElementById('fNombre').value = record.nombre || '';
    document.getElementById('fApellido').value = record.apellido || '';
    document.getElementById('fUsername').value = record.usuario || '';
    document.getElementById('fEmail').value = record.correo || '';
    document.getElementById('fEstado').value = record.estado || 'ACTIVO';

    if (record.id_rol) {
        document.getElementById('fRol').value = record.id_rol;
    }

    document.getElementById('fPassword').value = '';
    document.getElementById('fPasswordLabel').textContent = '> NUEVA_CONTRASEÑA (opcional)';
    document.getElementById('fPassword').placeholder = 'Dejar vacío para conservar la actual';
    document.getElementById('modalCreateTitle').textContent = `EDITAR_USUARIO_${record.usuario}.exe`;

    showModal('modalCreate');
};

window.saveRecord = async () => {
    const id = document.getElementById('editId').value.trim();

    const payload = {
        id: id ? Number(id) : undefined,
        nombre: document.getElementById('fNombre').value.trim(),
        apellido: document.getElementById('fApellido').value.trim(),
        usuario: document.getElementById('fUsername').value.trim(),
        correo: document.getElementById('fEmail').value.trim(),
        id_rol: Number(document.getElementById('fRol').value),
        estado: document.getElementById('fEstado').value,
        clave: document.getElementById('fPassword').value
    };

    try {
        const res = await fetch('../api/usuarios.php', {
            method: id ? 'PUT' : 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();

        if (!res.ok || !data.ok) {
            showToast(data.error || 'No se pudo guardar el usuario.');
            return;
        }

        closeModal('modalCreate');
        showToast(data.mensaje || 'Usuario guardado.');

        await loadDashboardData(false);

    } catch {
        showToast('Error de comunicación al guardar usuario.');
    }
};

window.viewRecord = (id) => {
    const record = appState.usuarios.find(r => Number(r.id) === Number(id));
    const body = document.getElementById('modalViewBody');

    if (!body || !record) return;

    appState.viewingItem = {
        type: 'usuario',
        id: Number(record.id)
    };

    document.getElementById('btnEditFromView').style.display =
        hasRole('ADMINISTRADOR') ? 'inline-flex' : 'none';

    body.innerHTML = `
        <div class="detail-grid">
            <div class="detail-item">
                <label>ID</label>
                <span>#${escapeHtml(record.id)}</span>
            </div>

            <div class="detail-item">
                <label>USUARIO</label>
                <span>${escapeHtml(record.usuario)}</span>
            </div>

            <div class="detail-item">
                <label>NOMBRE</label>
                <span>${escapeHtml(record.nombre)} ${escapeHtml(record.apellido)}</span>
            </div>

            <div class="detail-item">
                <label>CORREO</label>
                <span>${escapeHtml(record.correo)}</span>
            </div>

            <div class="detail-item">
                <label>ROL</label>
                <span>${escapeHtml(record.rol)}</span>
            </div>

            <div class="detail-item">
                <label>ESTADO</label>
                <span>${escapeHtml(record.estado)}</span>
            </div>

            <div class="detail-item">
                <label>ÚLTIMO ACCESO</label>
                <span>${escapeHtml(record.ultimo_acceso || 'Nunca')}</span>
            </div>

            <div class="detail-item">
                <label>CREACIÓN</label>
                <span>${escapeHtml(record.fecha_creacion || '-')}</span>
            </div>
        </div>
    `;

    showModal('modalView');
};

// --- CRUD SERVIDORES ---

window.openCreateServerModal = () => {
    document.getElementById('editServerId').value = '';
    document.getElementById('formServer').reset();
    document.getElementById('sPuerto').value = 22;
    document.getElementById('modalServerTitle').textContent = 'NUEVO_SERVIDOR.exe';

    showModal('modalServer');
};

window.editServer = (id) => {
    const srv = appState.servidores.find(s => Number(s.id) === Number(id));

    if (!srv) return;

    document.getElementById('editServerId').value = srv.id;
    document.getElementById('sNombre').value = srv.nombre || '';
    document.getElementById('sAmbiente').value = srv.id_ambiente;
    document.getElementById('sIp').value = srv.direccion_ip || '';
    document.getElementById('sPuerto').value = srv.puerto_ssh || 22;
    document.getElementById('sUsuarioSsh').value = srv.usuario_ssh || '';
    document.getElementById('sMetodoAuth').value = srv.metodo_autenticacion || 'KEY';
    document.getElementById('sSo').value = srv.sistema_operativo || '';
    document.getElementById('sEstado').value = srv.estado || 'ACTIVO';
    document.getElementById('sObs').value = srv.observaciones || '';
    document.getElementById('modalServerTitle').textContent = `EDITAR_${srv.nombre}.exe`;

    showModal('modalServer');
};

window.saveServer = async () => {
    const id = document.getElementById('editServerId').value.trim();

    const payload = {
        id: id ? Number(id) : undefined,
        nombre: document.getElementById('sNombre').value.trim(),
        id_ambiente: Number(document.getElementById('sAmbiente').value),
        direccion_ip: document.getElementById('sIp').value.trim(),
        puerto_ssh: Number(document.getElementById('sPuerto').value),
        usuario_ssh: document.getElementById('sUsuarioSsh').value.trim(),
        metodo_autenticacion: document.getElementById('sMetodoAuth').value,
        sistema_operativo: document.getElementById('sSo').value.trim(),
        estado: document.getElementById('sEstado').value,
        observaciones: document.getElementById('sObs').value.trim()
    };

    try {
        const res = await fetch('../api/servidores.php', {
            method: id ? 'PUT' : 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();

        if (!res.ok || !data.ok) {
            showToast(data.error || 'No se pudo guardar el servidor.');
            return;
        }

        closeModal('modalServer');
        showToast(data.mensaje || 'Servidor guardado.');

        await loadDashboardData(false);

    } catch {
        showToast('Error de comunicación al guardar servidor.');
    }
};

window.viewServer = (id) => {
    const srv = appState.servidores.find(s => Number(s.id) === Number(id));
    const body = document.getElementById('modalViewBody');

    if (!body || !srv) return;

    appState.viewingItem = {
        type: 'servidor',
        id: Number(srv.id)
    };

    document.getElementById('btnEditFromView').style.display =
        hasRole('ADMINISTRADOR', 'OPERADOR') ? 'inline-flex' : 'none';

    body.innerHTML = `
        <div class="detail-grid">
            <div class="detail-item">
                <label>ID</label>
                <span>#${escapeHtml(srv.id)}</span>
            </div>

            <div class="detail-item">
                <label>AMBIENTE</label>
                <span>${escapeHtml(srv.ambiente)}</span>
            </div>

            <div class="detail-item">
                <label>NOMBRE</label>
                <span>${escapeHtml(srv.nombre)}</span>
            </div>

            <div class="detail-item">
                <label>IP</label>
                <span>${escapeHtml(srv.direccion_ip)}</span>
            </div>

            <div class="detail-item">
                <label>SSH</label>
                <span>${escapeHtml(srv.usuario_ssh)}:${escapeHtml(srv.puerto_ssh)} (${escapeHtml(srv.metodo_autenticacion)})</span>
            </div>

            <div class="detail-item">
                <label>ESTADO</label>
                <span>${escapeHtml(srv.estado)}</span>
            </div>

            <div class="detail-item">
                <label>SISTEMA OPERATIVO</label>
                <span>${escapeHtml(srv.sistema_operativo || 'No definido')}</span>
            </div>

            <div class="detail-item">
                <label>OBSERVACIONES</label>
                <span>${escapeHtml(srv.observaciones || 'Sin observaciones')}</span>
            </div>
        </div>
    `;

    showModal('modalView');
};

window.editFromView = () => {
    const item = appState.viewingItem;

    if (!item) return;

    closeModal('modalView');

    if (item.type === 'usuario') {
        editRecord(item.id);
    }

    if (item.type === 'servidor') {
        editServer(item.id);
    }
};

// --- ELIMINAR ---

window.deleteRecord = (type, id, name) => {
    appState.pendingDelete = {
        type,
        id,
        name
    };

    const target = document.getElementById('deleteTarget');

    if (target) {
        target.textContent = `${type}: ${name}`;
    }

    showModal('modalDelete');
};

window.confirmDelete = async () => {
    const pending = appState.pendingDelete;

    if (!pending) return;

    const endpoint = pending.type === 'servidor'
        ? '../api/servidores.php'
        : '../api/usuarios.php';

    try {
        const res = await fetch(endpoint, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: pending.id
            })
        });

        const data = await res.json();

        closeModal('modalDelete');

        if (!res.ok || !data.ok) {
            showToast(data.error || 'No se pudo eliminar el registro.');
            return;
        }

        showToast(data.mensaje || 'Registro eliminado.');

        await loadDashboardData(false);

    } catch {
        closeModal('modalDelete');
        showToast('Error de comunicación al eliminar.');

    } finally {
        appState.pendingDelete = null;
    }
};

// --- EXPORTAR CSV ---

window.exportData = () => {
    const rows = appState.usuarios;

    if (!rows.length) {
        showToast('No hay usuarios para exportar.');
        return;
    }

    const header = [
        'ID',
        'Usuario',
        'Nombre',
        'Apellido',
        'Correo',
        'Rol',
        'Estado',
        'UltimoAcceso'
    ];

    const csvLines = [
        header.join(','),
        ...rows.map(r => [
            r.id,
            r.usuario,
            r.nombre,
            r.apellido,
            r.correo,
            r.rol,
            r.estado,
            r.ultimo_acceso || ''
        ].map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(','))
    ];

    const blob = new Blob(
        [csvLines.join('\n')],
        { type: 'text/csv;charset=utf-8;' }
    );

    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');

    a.href = url;
    a.download = 'compass_bank_usuarios.csv';
    a.click();

    URL.revokeObjectURL(url);

    showToast('Archivo CSV exportado.');
};

// --- NOTIFICACIONES TOAST ---

window.showToast = (msg) => {
    const container = document.getElementById('toastContainer');

    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.innerHTML = `<span>[COMPASS_LOG]</span> ${escapeHtml(msg)}`;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';

        setTimeout(() => toast.remove(), 300);
    }, 3200);
};