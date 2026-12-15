
(function () {
    const $ = (id) => document.getElementById(id);
    const DURATION = 900;       
    const shown = {};           
    const frames = {};        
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
        const table = $('serversTable');
        if (!table) return [];

        // Con DataTables toma TODAS las filas (no solo la página visible)
        if (window.jQuery && jQuery.fn.dataTable && jQuery.fn.dataTable.isDataTable(table)) {
            return jQuery(table).DataTable().rows().nodes().toArray();
        }
        return Array.from(table.querySelectorAll('tbody tr'));
    }

    function columnIndex(name) {
        const ths = Array.from(document.querySelectorAll('#serversTable thead th'));
        return ths.findIndex((th) => th.textContent.trim().toUpperCase() === name);
    }

    function compute() {
        const iEstado = columnIndex('ESTADO');
        const c = { total: 0, activos: 0, mant: 0, inact: 0 };
        if (iEstado < 0) return c;

        getRows().forEach((tr) => {
            const tds = tr.children;
            // Salta la fila de "sin datos" (colspan) o filas incompletas
            if (tds.length <= iEstado || tds[0].colSpan > 1) return;

            const estado = tds[iEstado].textContent.toUpperCase();

            c.total++;
            if (/\bMANTENIMIENTO\b/.test(estado)) c.mant++;
            else if (/\bINACTIVO\b/.test(estado)) c.inact++;
            else if (/\bACTIVO\b/.test(estado)) c.activos++;
        });
        return c;
    }

    function update(fromZero) {
        const c = compute();
        animate('sStatTotal', c.total, fromZero);
        animate('sStatActivos', c.activos, fromZero);
        animate('sStatMant', c.mant, fromZero);
        animate('sStatInact', c.inact, fromZero);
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
        const tbody = $('serversTableBody');
        if (tbody) {
            new MutationObserver(debounce(() => update(false), 150))
                .observe(tbody, { childList: true, subtree: true, characterData: true });
        }

        // Al entrar al módulo Servidores, repite la animación desde 0
        const sec = $('sec-servidores');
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