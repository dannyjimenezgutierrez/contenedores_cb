
/* ==========================================================
   AUDIT ANALYTICS - Gráficas construidas sin librerías externas
   Lee appState.historial utilizado por admin.js.
   ========================================================== */
(function () {
    'use strict';

    const $ = (id) => document.getElementById(id);

    function getAuditRows() {
        try {
            if (typeof appState !== 'undefined' && Array.isArray(appState.historial)) {
                return appState.historial;
            }
        } catch (error) {
            // appState todavía puede no estar inicializado durante la carga.
        }

        if (window.appState && Array.isArray(window.appState.historial)) {
            return window.appState.historial;
        }

        return [];
    }

    function parseAuditDate(value) {
        if (!value) return null;

        const normalized = String(value).trim().replace(' ', 'T');
        const date = new Date(normalized);

        return Number.isNaN(date.getTime()) ? null : date;
    }

    function renderActions(rows) {
        const target = $('analyticsActions');
        if (!target) return;

        const counts = new Map();

        rows.forEach((row) => {
            const action = String(row.accion || 'OTRA').trim() || 'OTRA';
            counts.set(action, (counts.get(action) || 0) + 1);
        });

        const entries = [...counts.entries()]
            .sort((a, b) => b[1] - a[1]);

        if (!entries.length) {
            target.innerHTML =
                '<div class="audit-chart-empty">NO HAY OPERACIONES REGISTRADAS.</div>';
            return;
        }

        const max = Math.max(...entries.map((item) => item[1]), 1);

        target.replaceChildren();

        entries.forEach(([name, count]) => {
            const row = document.createElement('div');
            row.className = 'audit-action-row';

            const label = document.createElement('span');
            label.className = 'audit-action-name';
            label.textContent = name.toUpperCase();
            label.title = name;

            const track = document.createElement('div');
            track.className = 'audit-action-track';

            const fill = document.createElement('div');
            fill.className = 'audit-action-fill';
            fill.style.width = `${(count / max) * 100}%`;

            track.appendChild(fill);

            const value = document.createElement('strong');
            value.className = 'audit-action-value';
            value.textContent = String(count);

            row.append(label, track, value);
            target.appendChild(row);
        });
    }

    function renderTimeline(rows) {
        const target = $('analyticsTimeline');
        if (!target) return;

        const today = new Date();
        today.setHours(0, 0, 0, 0);

        const days = [];

        for (let offset = 6; offset >= 0; offset--) {
            const date = new Date(today);
            date.setDate(today.getDate() - offset);

            days.push({
                date,
                count: 0
            });
        }

        rows.forEach((row) => {
            const date = parseAuditDate(
                row.fecha_operacion || row.fecha || row.created_at
            );

            if (!date) return;

            date.setHours(0, 0, 0, 0);

            const day = days.find(
                (item) => item.date.getTime() === date.getTime()
            );

            if (day) {
                day.count++;
            }
        });

        const width = 520;
        const height = 190;

        const left = 28;
        const right = 18;
        const top = 20;
        const bottom = 34;

        const plotW = width - left - right;
        const plotH = height - top - bottom;

        const max = Math.max(
            ...days.map((day) => day.count),
            1
        );

        const points = days.map((day, index) => ({
            x: left + (plotW / 6) * index,
            y: top + plotH - (day.count / max) * plotH,
            count: day.count,
            label: day.date
                .toLocaleDateString('es-ES', { weekday: 'short' })
                .replace('.', '')
        }));

        const polyline = points
            .map((point) => `${point.x},${point.y}`)
            .join(' ');

        const area = `${left},${top + plotH} ${polyline} ${left + plotW},${top + plotH}`;

        const grid = [0, 1, 2, 3].map((step) => {
            const y = top + (plotH / 3) * step;

            return `
                <line
                    class="audit-timeline-grid"
                    x1="${left}"
                    y1="${y}"
                    x2="${left + plotW}"
                    y2="${y}"
                />
            `;
        }).join('');

        const labels = points.map((point) => `
            <text
                class="audit-timeline-label"
                x="${point.x}"
                y="${height - 10}"
                text-anchor="middle"
            >${point.label}</text>
        `).join('');

        const dots = points.map((point) => `
            <circle
                class="audit-timeline-point"
                cx="${point.x}"
                cy="${point.y}"
                r="4"
            >
                <title>${point.count} eventos</title>
            </circle>
        `).join('');

        const counts = points.map((point) => `
            <text
                class="audit-timeline-count"
                x="${point.x}"
                y="${Math.max(point.y - 10, 11)}"
                text-anchor="middle"
            >${point.count}</text>
        `).join('');

        target.innerHTML = `
            <svg
                viewBox="0 0 ${width} ${height}"
                role="img"
                aria-label="Evolución de eventos de los últimos siete días"
            >
                <defs>
                    <linearGradient
                        id="auditTimelineGradient"
                        x1="0"
                        x2="0"
                        y1="0"
                        y2="1"
                    >
                        <stop
                            offset="0%"
                            stop-color="#35d7e8"
                            stop-opacity=".25"
                        />
                        <stop
                            offset="100%"
                            stop-color="#35d7e8"
                            stop-opacity="0"
                        />
                    </linearGradient>
                </defs>

                ${grid}

                <polygon
                    class="audit-timeline-area"
                    points="${area}"
                />

                <polyline
                    class="audit-timeline-line"
                    points="${polyline}"
                />

                ${dots}
                ${counts}
                ${labels}
            </svg>
        `;
    }

    function render() {
        const rows = getAuditRows();

        renderActions(rows);
        renderTimeline(rows);

        const stamp = $('analyticsUpdated');

        if (stamp) {
            stamp.textContent =
                `ACTUALIZADO: ${new Date().toLocaleTimeString('es-ES')}`;
        }
    }

    window.renderAuditAnalytics = render;

    document.addEventListener('DOMContentLoaded', render);

    // Respaldo para refrescos de datos de admin.js.
    window.setInterval(render, 2500);

})();
