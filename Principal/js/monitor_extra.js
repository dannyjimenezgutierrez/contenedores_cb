/**
 * COMPASS BANK & TRUST - MONITOR EXTRA (CONTENEDORES / TRÁFICO RED)
 * Cargar DESPUÉS de monitor.js
 */
(function () {
    const $ = (id) => document.getElementById(id);
    const INTERVAL_MS = 5000;
    const HISTORY = 60;
    const SVG_NS = 'http://www.w3.org/2000/svg';

    let busy = false;
    let prev = null;
    const histRx = [];
    const histTx = [];

    // ── Utilidades ──────────────────────────────────────────
    function fmtRate(bytesPerSec) {
        const v = Math.max(0, bytesPerSec);
        if (v >= 1048576) return (v / 1048576).toFixed(2) + ' MB/s';
        if (v >= 1024) return (v / 1024).toFixed(1) + ' KB/s';
        return v.toFixed(0) + ' B/s';
    }

    async function getJson(url) {
        const res = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });
        if (res.status === 401) { window.location.href = '../Login/index.html'; return null; }
        if (!res.ok) return { error: 'HTTP ' + res.status };
        return res.json();
    }

    function fillRows(tbodyId, rows, cols, emptyText) {
        const tb = $(tbodyId);
        if (!tb) return;
        tb.replaceChildren();

        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = cols;
            td.textContent = emptyText || 'Sin datos.';
            tr.appendChild(td);
            tb.appendChild(tr);
            return;
        }

        rows.forEach((cells) => {
            const tr = document.createElement('tr');
            cells.forEach((c) => {
                const td = document.createElement('td');
                if (c instanceof Node) td.appendChild(c);
                else td.textContent = c; // textContent evita XSS
                tr.appendChild(td);
            });
            tb.appendChild(tr);
        });
    }

    // ── Gráfica de tráfico (SVG) ────────────────────────────
    function drawSpark() {
        const svg = $('netSpark');
        if (!svg) return;
        svg.replaceChildren();

        const W = 300, H = 60;
        const max = Math.max(1024, ...histRx, ...histTx);

        const line = (data, cls) => {
            if (data.length < 2) return;
            const step = W / (HISTORY - 1);
            const offset = (HISTORY - data.length) * step;
            const pts = data.map((v, i) =>
                (offset + i * step).toFixed(1) + ',' + (H - 3 - (v / max) * (H - 6)).toFixed(1)
            ).join(' ');
            const pl = document.createElementNS(SVG_NS, 'polyline');
            pl.setAttribute('points', pts);
            pl.setAttribute('class', cls);
            svg.appendChild(pl);
        };

        line(histRx, 'rx');
        line(histTx, 'tx');
    }

    function push(arr, v) {
        arr.push(v);
        if (arr.length > HISTORY) arr.shift();
    }

    // ── Tráfico de red ──────────────────────────────────────
    async function loadNet() {
        const d = await getJson('../api/net_stats.php');
        if (!d) return;
        if (d.error) { $('netStamp').textContent = d.error; return; }

        if (prev && d.ts > prev.ts) {
            const dt = d.ts - prev.ts;
            const rx = Math.max(0, (d.rx - prev.rx) / dt);
            const tx = Math.max(0, (d.tx - prev.tx) / dt);

            $('netRx').textContent = fmtRate(rx);
            $('netTx').textContent = fmtRate(tx);
            push(histRx, rx);
            push(histTx, tx);
            drawSpark();
            $('netStamp').textContent = 'en vivo';
        }
        prev = { rx: d.rx, tx: d.tx, ts: d.ts };
    }

    // ── Contenedores ────────────────────────────────────────
    async function loadContainers() {
        const d = await getJson('../api/containers.php');
        if (!d) return;

        if (d.error) {
            $('ctCount').textContent = 'sin datos';
            fillRows('ctBody', [], 4, d.error);
            return;
        }

        $('ctCount').textContent = d.running + '/' + d.total + ' activos';

        fillRows('ctBody', (d.containers || []).map((c) => {
            const badge = document.createElement('span');
            const up = c.state === 'running';
            badge.className = 'mon-badge ' + (up ? 'ok' : 'bad');
            badge.textContent = up ? 'ACTIVO' : c.state.toUpperCase();
            return [
                c.name,
                badge,
                up ? Number(c.cpu).toFixed(1) : '—',
                up ? Number(c.mem).toFixed(1) : '—'
            ];
        }), 4, 'No hay contenedores.');
    }

    // ── Ciclo de refresco ───────────────────────────────────
    async function refreshExtra() {
        if (busy) return;
        if (document.hidden) return;
        const sec = $('sec-dashboard');
        if (!sec || !sec.classList.contains('active')) return;

        busy = true;
        try {
            await Promise.all([loadNet(), loadContainers()]);
        } catch (e) {
            console.error('[monitor-extra]', e);
        } finally {
            busy = false;
        }
    }

    // Que el botón "sincronizar" de admin.js también actualice estos paneles
    const original = window.refreshMonitor;
    window.refreshMonitor = async function () {
        if (typeof original === 'function') await original();
        await refreshExtra();
    };

    document.addEventListener('DOMContentLoaded', () => {
        refreshExtra();
        setInterval(refreshExtra, INTERVAL_MS);
    });
})();
