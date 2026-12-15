/**
 * COMPASS BANK & TRUST - TARJETAS DEL MÓDULO AUDITORÍA
 * Lee la tabla #auditTable y actualiza las tarjetas con animación de conteo.
 * Cargar DESPUÉS de admin.js
 */
(function () {
    const $ = (id) => document.getElementById(id);
    const DURATION = 900;       // ms de la animación de conteo
    const shown = {};           // último valor mostrado por tarjeta
    const frames = {};          // requestAnimationFrame activo por tarjeta
    let sectionWasActive = false;

    // ── Animación de conteo (0 → valor) ─────────────────────
    function animate(id, to, fromZero) {
        const el = $(id);
        if (!el) return;

        const from = fromZero ? 0 : (shown[id] || 0);
        if (frames[id]) cancelAnimationFrame(frames[id]);

        if (from === to) {
            el.textContent = String(to);
            shown[id] = to;
            return;
        }

        const start = performance.now();
        const step = (now) => {
            const t = Math.min(1, (now - start) / DURATION);
            const eased = 1 - Math.pow(1 - t, 3);          // ease-out
            const val = Math.round(from + (to - from) * eased);
            el.textContent = String(val);
            shown[id] = val;
            if (t < 1) frames[id] = requestAnimationFrame(step);
        };
        frames[id] = requestAnimationFrame(step);
    }

    // ── Lectura de la tabla ─────────────────────────────────
    function getRows() {
        const table = $('auditTable');
        if (!table) return [];

        // Con DataTables toma TODAS las filas (no solo la página visible)
        if (window.jQuery && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable(table)) {
            return jQuery(table).DataTable().rows().nodes().toArray();
        }
        return Array.from(table.querySelectorAll('tbody tr'));
    }

    function columnIndex(name) {
        const ths = Array.from(document.querySelectorAll('#auditTable thead th'));
        return ths.findIndex((th) => th.textContent.trim().toUpperCase() === name);
    }

    // Fecha local de hoy en formato YYYY-MM-DD
    function todayStr() {
        const d = new Date();
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
    }

    function compute() {
        const iFecha = columnIndex('FECHA');
        const iUsuario = columnIndex('USUARIO');
        const iRes = columnIndex('RESULTADO');
        const c = { total: 0, ok: 0, fail: 0, hoy: 0, usuarios: 0 };
        if (iFecha < 0 || iUsuario < 0 || iRes < 0) return c;

        const hoy = todayStr();
        const users = new Set();
        const maxIdx = Math.max(iFecha, iUsuario, iRes);

        getRows().forEach((tr) => {
            const tds = tr.children;
            // Salta la fila de "sin datos" (colspan) o filas incompletas
            if (tds.length <= maxIdx || tds[0].colSpan > 1) return;

            const fecha = tds[iFecha].textContent.trim();
            const usuario = tds[iUsuario].textContent.trim().toUpperCase();
            const res = tds[iRes].textContent.toUpperCase();

            c.total++;
            if (/\bEXITOSO\b/.test(res)) c.ok++;
            else c.fail++;                       // FALLIDO, ERROR, DENEGADO, etc.
            if (fecha.startsWith(hoy)) c.hoy++;
            if (usuario) users.add(usuario);
        });

        c.usuarios = users.size;
        return c;
    }

    function update(fromZero) {
        const c = compute();
        animate('aStatTotal', c.total, fromZero);
        animate('aStatOk', c.ok, fromZero);
        animate('aStatFail', c.fail, fromZero);
        animate('aStatHoy', c.hoy, fromZero);
        animate('aStatUsers', c.usuarios, fromZero);
    }

    // ── Observadores ────────────────────────────────────────
    function debounce(fn, ms) {
        let t;
        return function () {
            clearTimeout(t);
            t = setTimeout(fn, ms);
        };
    }

    document.addEventListener('DOMContentLoaded', () => {
        update(false);

        // Cada vez que cambia la tabla (carga, sincronizar, filtrar)
        const tbody = $('auditTableBody');
        if (tbody) {
            new MutationObserver(debounce(() => update(false), 150))
                .observe(tbody, { childList: true, subtree: true, characterData: true });
        }

        // Al entrar al módulo Auditoría, repite la animación desde 0
        const sec = $('sec-auditoria');
        if (sec) {
            sectionWasActive = sec.classList.contains('active');
            new MutationObserver(() => {
                const active = sec.classList.contains('active');
                if (active && !sectionWasActive) update(true);
                sectionWasActive = active;
            }).observe(sec, { attributes: true, attributeFilter: ['class'] });
        }
    });
})();
