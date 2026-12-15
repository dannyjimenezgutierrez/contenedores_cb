
/**
 * COMPASS BANK & TRUST
 * DATABASE ACTIVITY MONITOR
 * MySQL / MariaDB
 */
(function () {
    'use strict';

    const $ = (id) => document.getElementById(id);
    const INTERVAL_MS = 5000;

    let timer = null;
    let busy = false;
    let initialized = false;

    const formatNumber = (value) =>
        Number(value || 0).toLocaleString('es-ES');

    function formatBytes(bytes) {
        const value = Number(bytes || 0);

        if (value === 0) return '0 B';

        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        const index = Math.min(
            Math.floor(Math.log(value) / Math.log(1024)),
            units.length - 1
        );

        return `${(value / Math.pow(1024, index)).toFixed(2)} ${units[index]}`;
    }

    function setText(id, value) {
        const element = $(id);
        if (element) element.textContent = value;
    }

    function showStatus(message, type = '') {
        const element = $('dbMonitorStatus');

        if (!element) return;

        element.textContent = message;
        element.className = 'db-monitor-status ' + type;
    }

    function setMetric(id, value) {
        setText(id, formatNumber(value));
    }

    function escapeHTML(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function loadBases() {
        const response = await fetch('../api/dashboard.php', {
            cache: 'no-store'
        });

        const data = await response.json();

        if (!response.ok || !data.ok) {
            throw new Error(data.error || 'No se pudieron cargar las bases.');
        }

        const select = $('dbMonitorSelect');
        if (!select) return;

        const previous = select.value;

        const bases = (data.bases_datos || []).filter(base =>
            String(base.motor || '').match(/mysql|mariadb/i)
        );

        select.innerHTML = '<option value="">SELECCIONAR BASE DE DATOS...</option>';

        bases.forEach(base => {
            const option = document.createElement('option');
            option.value = base.id;
            option.textContent =
                `${base.nombre} | ${base.motor} | ${base.direccion_ip}`;

            select.appendChild(option);
        });

        if (bases.some(base => String(base.id) === previous)) {
            select.value = previous;
        } else {
            const active = bases.find(base => base.estado === 'ACTIVA');
            if (active) select.value = active.id;
        }

        if (!bases.length) {
            showStatus('NO HAY BASES MYSQL/MARIADB REGISTRADAS.', 'warning');
        }

        return bases.length;
    }

    function resetMetrics() {
        [
            'dbConnections',
            'dbMaxConnections',
            'dbRunning',
            'dbSlow',
            'dbQueries',
            'dbCommit',
            'dbRollback',
            'dbTables',
            'dbDataSize',
            'dbIndexSize',
            'dbTotalSize',
            'dbSelect',
            'dbInsert',
            'dbUpdate',
            'dbDelete'
        ].forEach(id => setText(id, '--'));

        setText('dbMonitorVersion', '--');
        setText('dbMonitorUptime', '--');
        setText('dbMonitorConnectionBar', '0%');

        const bar = $('dbMonitorConnectionFill');
        if (bar) bar.style.width = '0%';

        const body = $('dbProcessesBody');

        if (body) {
            body.innerHTML =
                '<tr><td colspan="6">Esperando información...</td></tr>';
        }
    }

    function formatUptime(seconds) {
        const total = Number(seconds || 0);

        const days = Math.floor(total / 86400);
        const hours = Math.floor((total % 86400) / 3600);
        const minutes = Math.floor((total % 3600) / 60);

        return `${days}d ${hours}h ${minutes}m`;
    }

    function renderProcesses(processes) {
        const body = $('dbProcessesBody');
        if (!body) return;

        if (!processes || !processes.length) {
            body.innerHTML =
                '<tr><td colspan="6">No hay procesos visibles para esta base.</td></tr>';
            return;
        }

        body.innerHTML = processes.map(process => `
            <tr>
                <td>${escapeHTML(process.pid)}</td>
                <td>${escapeHTML(process.usuario)}</td>
                <td>${escapeHTML(process.estado)}</td>
                <td>${escapeHTML(process.tiempo)} s</td>
                <td>${escapeHTML(process.detalle || '-')}</td>
                <td class="db-query-cell"
                    title="${escapeHTML(process.consulta || '')}">
                    ${escapeHTML(process.consulta || 'Sin consulta')}
                </td>
            </tr>
        `).join('');
    }

    function renderData(data) {
        const m = data.metricas;

        setMetric('dbConnections', m.conexiones_activas);
        setMetric('dbMaxConnections', m.conexiones_maximas);
        setMetric('dbRunning', m.consultas_activas);
        setMetric('dbSlow', m.consultas_lentas);
        setMetric('dbQueries', m.consultas_totales);
        setMetric('dbCommit', m.transacciones_commit);
        setMetric('dbRollback', m.transacciones_rollback);

        setMetric('dbTables', m.tablas);

        setText('dbDataSize', formatBytes(m.datos_bytes));
        setText('dbIndexSize', formatBytes(m.indices_bytes));
        setText('dbTotalSize', formatBytes(m.total_bytes));

        setMetric('dbSelect', m.consultas_select);
        setMetric('dbInsert', m.consultas_insert);
        setMetric('dbUpdate', m.consultas_update);
        setMetric('dbDelete', m.consultas_delete);

        setText('dbMonitorVersion', data.base.version);
        setText('dbMonitorUptime', formatUptime(m.uptime));

        const percent = Math.min(
            100,
            Math.max(0, Number(m.conexiones_porcentaje || 0))
        );

        const bar = $('dbMonitorConnectionFill');

        if (bar) {
            bar.style.width = `${percent}%`;
            bar.classList.toggle('danger', percent >= 85);
            bar.classList.toggle('warning', percent >= 70 && percent < 85);
        }

        setText('dbMonitorConnectionBar', `${percent}%`);

        setText(
            'dbMonitorStamp',
            `ACTUALIZADO: ${data.actualizado}`
        );

        setText(
            'dbMonitorScope',
            data.alcance || ''
        );

        renderProcesses(data.procesos);

        if (data.advertencia_procesos) {
            showStatus(data.advertencia_procesos, 'warning');
        } else {
            showStatus('CONEXIÓN ESTABLE · MONITOREO ACTIVO', 'success');
        }
    }

    async function refreshMonitor() {
        const select = $('dbMonitorSelect');
        if (!select || busy) return;

        const id = select.value;

        if (!id) {
            resetMetrics();
            showStatus('SELECCIONE UNA BASE DE DATOS.', 'warning');
            return;
        }

        busy = true;

        try {
            const response = await fetch(
                `../api/database_monitor.php?id=${encodeURIComponent(id)}`,
                { cache: 'no-store' }
            );

            const data = await response.json();

            if (!response.ok || !data.ok) {
                throw new Error(data.error || 'Error consultando el monitor.');
            }

            renderData(data);

        } catch (error) {
            showStatus(error.message, 'error');
            setText('dbMonitorStamp', 'SIN ACTUALIZACIÓN');

        } finally {
            busy = false;
        }
    }

    function startTimer() {
        if (timer) clearInterval(timer);

        timer = setInterval(() => {
            const section = $('sec-basesdatos');

            if (
                section &&
                section.classList.contains('active') &&
                !document.hidden
            ) {
                refreshMonitor();
            }
        }, INTERVAL_MS);
    }

    async function init() {
        if (initialized) return;
        initialized = true;

        const select = $('dbMonitorSelect');

        if (!select) return;

        select.addEventListener('change', refreshMonitor);

        const refreshButton = $('dbMonitorRefresh');

        if (refreshButton) {
            refreshButton.addEventListener('click', refreshMonitor);
        }

        try {
            const total = await loadBases();

            if (total > 0) {
                await refreshMonitor();
            }
        } catch (error) {
            showStatus(error.message, 'error');
        }

        startTimer();
    }

    document.addEventListener('DOMContentLoaded', init);

    // Por si el archivo se carga después de DOMContentLoaded.
    if (document.readyState !== 'loading') {
        init();
    }

})();
