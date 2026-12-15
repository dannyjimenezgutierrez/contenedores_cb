
/**
 * COMPASS BANK & TRUST - MONITOR EXTRA
 * CONTENEDORES / TRÁFICO DE RED
 *
 * Actualiza el tráfico de red en PRINCIPAL y USUARIOS.
 * Los contenedores se consultan únicamente en PRINCIPAL.
 * Cargar DESPUÉS de monitor.js.
 */
(function () {
    'use strict';

    const $ = (id) => document.getElementById(id);
    const INTERVAL_MS = 5000;
    const HISTORY = 60;
    const SVG_NS = 'http://www.w3.org/2000/svg';

    let busy = false;
    let prev = null;

    const histRx = [];
    const histTx = [];

    function setText(id, value) {
        const element = $(id);
        if (element) element.textContent = value;
    }

    function fmtRate(bytesPerSec) {
        const value = Math.max(0, Number(bytesPerSec) || 0);

        if (value >= 1048576) {
            return (value / 1048576).toFixed(2) + ' MB/s';
        }

        if (value >= 1024) {
            return (value / 1024).toFixed(1) + ' KB/s';
        }

        return value.toFixed(0) + ' B/s';
    }

    async function getJson(url) {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        if (response.status === 401) {
            window.location.href = '../Login/index.html';
            return null;
        }

        if (!response.ok) {
            return { error: 'HTTP ' + response.status };
        }

        return response.json();
    }

    function fillRows(tbodyId, rows, cols, emptyText) {
        const tbody = $(tbodyId);
        if (!tbody) return;

        tbody.replaceChildren();

        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = cols;
            td.textContent = emptyText || 'Sin datos.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        rows.forEach((cells) => {
            const tr = document.createElement('tr');

            cells.forEach((cell) => {
                const td = document.createElement('td');

                if (cell instanceof Node) {
                    td.appendChild(cell);
                } else {
                    td.textContent = String(cell ?? '');
                }

                tr.appendChild(td);
            });

            tbody.appendChild(tr);
        });
    }

    // GRÁFICAS SVG

    function push(history, value) {
        history.push(value);
        if (history.length > HISTORY) history.shift();
    }

    function drawSpark(svgId) {
        const svg = $(svgId);
        if (!svg) return;

        svg.replaceChildren();

        const width = 300;
        const height = 60;
        const max = Math.max(1024, ...histRx, ...histTx);

        function drawLine(data, className) {
            if (data.length < 2) return;

            const step = width / (HISTORY - 1);
            const offset = (HISTORY - data.length) * step;

            const points = data.map((value, index) => {
                const x = offset + index * step;
                const y = height - 3 - (value / max) * (height - 6);
                return x.toFixed(1) + ',' + y.toFixed(1);
            }).join(' ');

            const polyline = document.createElementNS(SVG_NS, 'polyline');
            polyline.setAttribute('points', points);
            polyline.setAttribute('class', className);
            svg.appendChild(polyline);
        }

        drawLine(histRx, 'rx');
        drawLine(histTx, 'tx');
    }

    function drawAllSparks() {
        drawSpark('netSpark');
        drawSpark('usersNetSpark');
    }

    // TRÁFICO DE RED: PRINCIPAL Y USUARIOS

    function updateNetworkPanels(rx, tx) {
        const download = fmtRate(rx);
        const upload = fmtRate(tx);

        setText('netRx', download);
        setText('netTx', upload);
        setText('netStamp', 'en vivo');

        setText('usersNetRx', download);
        setText('usersNetTx', upload);
        setText('usersNetStamp', 'en vivo');

        drawAllSparks();
    }

    function updateNetworkStatus(message) {
        setText('netStamp', message);
        setText('usersNetStamp', message);
    }

    async function loadNet() {
        const data = await getJson('../api/net_stats.php');
        if (!data) return;

        if (data.error) {
            updateNetworkStatus(data.error);
            return;
        }

        const rxBytes = Number(data.rx);
        const txBytes = Number(data.tx);
        const timestamp = Number(data.ts);

        if (
            !Number.isFinite(rxBytes) ||
            !Number.isFinite(txBytes) ||
            !Number.isFinite(timestamp)
        ) {
            updateNetworkStatus('datos inválidos');
            return;
        }

        if (prev && timestamp > prev.ts) {
            const elapsed = timestamp - prev.ts;
            const rx = Math.max(0, (rxBytes - prev.rx) / elapsed);
            const tx = Math.max(0, (txBytes - prev.tx) / elapsed);

            push(histRx, rx);
            push(histTx, tx);

            updateNetworkPanels(rx, tx);
        } else if (!prev) {
            updateNetworkStatus('calculando...');
        }

        prev = {
            rx: rxBytes,
            tx: txBytes,
            ts: timestamp
        };
    }

    // CONTENEDORES EN VIVO: SOLO PRINCIPAL

    async function loadContainers() {
        const data = await getJson('../api/containers.php');
        if (!data) return;

        if (data.error) {
            setText('ctCount', 'sin datos');
            fillRows('ctBody', [], 4, data.error);
            return;
        }

        setText('ctCount', data.running + '/' + data.total + ' activos');

        const containers = Array.isArray(data.containers)
            ? data.containers
            : [];

        fillRows('ctBody', containers.map((container) => {
            const badge = document.createElement('span');
            const running = container.state === 'running';

            badge.className = 'mon-badge ' + (running ? 'ok' : 'bad');
            badge.textContent = running
                ? 'ACTIVO'
                : String(container.state || 'DESCONOCIDO').toUpperCase();

            return [
                container.name || '',
                badge,
                running ? Number(container.cpu || 0).toFixed(1) : '—',
                running ? Number(container.mem || 0).toFixed(1) : '—'
            ];
        }), 4, 'No hay contenedores.');
    }

    // DETECCIÓN DEL MÓDULO ACTIVO

    function isSectionActive(id) {
        const section = $(id);
        return Boolean(section && section.classList.contains('active'));
    }

    // CICLO DE ACTUALIZACIÓN

    async function refreshExtra() {
        if (busy || document.hidden) return;

        const dashboardActive = isSectionActive('sec-dashboard');
        const usersActive = isSectionActive('sec-usuarios');

        if (!dashboardActive && !usersActive) return;

        busy = true;

        try {
            const tasks = [loadNet()];

            if (dashboardActive) {
                tasks.push(loadContainers());
            }

            await Promise.all(tasks);
        } catch (error) {
            console.error('[COMPASS BANK - MONITOR EXTRA]', error);
        } finally {
            busy = false;
        }
    }

    const originalRefreshMonitor = window.refreshMonitor;

    window.refreshMonitor = async function () {
        if (typeof originalRefreshMonitor === 'function') {
            await originalRefreshMonitor();
        }

        await refreshExtra();
    };

    // INICIALIZACIÓN

    document.addEventListener('DOMContentLoaded', function () {
        refreshExtra();
        window.setInterval(refreshExtra, INTERVAL_MS);
    });
})();
