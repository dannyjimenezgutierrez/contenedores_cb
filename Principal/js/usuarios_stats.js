/**
 * COMPASS BANK & TRUST - TARJETAS DEL MÓDULO USUARIOS
 * Lee la tabla #mainTable y actualiza las tarjetas con animación de conteo.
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
        const table = $('mainTable');
        if (!table) return [];

        // Si usas DataTables, toma TODAS las filas (no solo la página visible)
        if (window.jQuery && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable(table)) {
            return jQuery(table).DataTable().rows().nodes().toArray();
        }
        return Array.from(table.querySelectorAll('tbody tr'));
    }

    function columnIndex(name) {
        const ths = Array.from(document.querySelectorAll('#mainTable thead th'));
        return ths.findIndex((th) => th.textContent.trim().toUpperCase() === name);
    }

    function compute() {
        const iRol = columnIndex('ROL');
        const iEstado = columnIndex('ESTADO');
        const c = { total: 0, admin: 0, activos: 0, bloq: 0 };
        if (iRol < 0 || iEstado < 0) return c;

        getRows().forEach((tr) => {
            const tds = tr.children;
            // Salta la fila de "sin datos" (colspan) o filas incompletas
            if (tds.length <= Math.max(iRol, iEstado) || tds[0].colSpan > 1) return;

            const rol = tds[iRol].textContent.toUpperCase();
            const estado = tds[iEstado].textContent.toUpperCase();

            c.total++;
            if (rol.includes('ADMIN')) c.admin++;
            if (/\bBLOQUEADO\b/.test(estado)) c.bloq++;
            else if (/\bACTIVO\b/.test(estado)) c.activos++;   // INACTIVO no coincide
        });
        return c;
    }

    function update(fromZero) {
        const c = compute();
        animate('uStatTotal', c.total, fromZero);
        animate('uStatAdmin', c.admin, fromZero);
        animate('uStatActivos', c.activos, fromZero);
        animate('uStatBloq', c.bloq, fromZero);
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

        // Cada vez que cambia la tabla (carga, crear, editar, eliminar, filtrar)
        const tbody = $('tableBody');
        if (tbody) {
            new MutationObserver(debounce(() => update(false), 150))
                .observe(tbody, { childList: true, subtree: true, characterData: true });
        }

        // Al entrar al módulo Usuarios, repite la animación desde 0
        const sec = $('sec-usuarios');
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