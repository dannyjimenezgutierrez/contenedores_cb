/**
 * COMPASS BANK & TRUST - MONITOR (HTOP / PING)
 * Cargar DESPUÉS de admin.js
 */
(function () {
    const $ = (id) => document.getElementById(id);
    const INTERVAL_MS = 5000;
    let busy = false;

    function setBar(barId, valId, pct) {
        const v = Number(pct) || 0;
        const bar = $(barId);
        if (!bar) return;
        bar.style.width = Math.min(100, v) + '%';
        bar.className = v > 85 ? 'bad' : v > 60 ? 'warn' : 'ok';
        $(valId).textContent = v.toFixed(1) + '%';
    }

    function fillRows(tbodyId, rows, emptyCols) {
        const tb = $(tbodyId);
        if (!tb) return;
        tb.replaceChildren();

        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = emptyCols;
            td.textContent = 'Sin datos.';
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

    async function getJson(url) {
        const res = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });
        if (res.status === 401) { window.location.href = '../Login/index.html'; return null; }
        if (!res.ok) return { error: 'HTTP ' + res.status };
        return res.json();
    }

    function showHtopError(msg) {
        $('htopUptime').textContent = msg;
        fillRows('htopBody', [], 5);
    }

    async function loadHtop() {
        const d = await getJson('../api/system_stats.php');
        if (!d) return;
        if (d.error) { showHtopError(d.error); return; }

        setBar('barCpu', 'valCpu', d.cpu);
        setBar('barMem', 'valMem', d.mem);
        setBar('barSwap', 'valSwap', d.swap);

        $('htopLoad').textContent = (d.load || []).join(' / ');
        $('htopTasks').textContent = d.tasks;
        $('htopUptime').textContent = 'uptime: ' + d.uptime;

        fillRows('htopBody', (d.procs || []).map((p) => [
            p.pid, p.user, Number(p.cpu).toFixed(1), Number(p.mem).toFixed(1), p.cmd
        ]), 5);
    }

    async function loadPing() {
        const d = await getJson('../api/ping.php');
        if (!d) return;
        if (d.error) { $('pingStamp').textContent = d.error; fillRows('pingBody', [], 4); return; }

        $('pingStamp').textContent = 'actualizado ' + d.time;

        fillRows('pingBody', (d.hosts || []).map((h) => {
            const badge = document.createElement('span');
            badge.className = 'mon-badge ' + (h.ok ? 'ok' : 'bad');
            badge.textContent = h.ok ? 'ONLINE' : 'SIN RESPUESTA';
            return [h.name, h.ip, h.ok ? Number(h.ms).toFixed(1) + ' ms' : '—', badge];
        }), 4);
    }

    async function refreshMonitor() {
        if (busy) return;                 // evita solapar peticiones
        if (document.hidden) return;      // pestaña en segundo plano
        const sec = $('sec-dashboard');
        if (!sec || !sec.classList.contains('active')) return;

        busy = true;
        try {
            await Promise.all([loadHtop(), loadPing()]);
        } catch (e) {
            console.error('[monitor]', e);
        } finally {
            busy = false;
        }
    }

    // Expuesto para admin.js (botón sincronizar y volver al dashboard)
    window.refreshMonitor = refreshMonitor;

    document.addEventListener('DOMContentLoaded', () => {
        refreshMonitor();
        setInterval(refreshMonitor, INTERVAL_MS);
    });
})();