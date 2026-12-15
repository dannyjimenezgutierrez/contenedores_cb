
/**
 * =====================================================
 * COMPASS BANK & TRUST
 * DATABASE ENGINES INVENTORY
 * =====================================================
 *
 * Muestra la distribución de las bases de datos
 * registradas por manejador.
 *
 * Utiliza appState.bases de admin.js.
 * No realiza consultas adicionales al servidor.
 */

(function () {
    'use strict';

    const $ = (id) => document.getElementById(id);

    const ENGINES = [
        { name: 'MySQL', color: '#16a34a' },
        { name: 'PostgreSQL', color: '#3b82f6' },
        { name: 'Oracle', color: '#dc2626' },
        { name: 'SQLite', color: '#a78bfa' },
        { name: 'Redis', color: '#eab308' },
        { name: 'MongoDB', color: '#0d9488' }
    ];

    /**
     * Normalizar nombres de motores.
     */
    function normalizeMotor(value) {
        const motor = String(value || '')
            .trim()
            .toUpperCase();

        if (motor.includes('MYSQL') || motor.includes('MARIADB')) {
            return 'MySQL';
        }

        if (motor.includes('POSTGRES')) {
            return 'PostgreSQL';
        }

        if (motor.includes('ORACLE')) {
            return 'Oracle';
        }

        if (motor.includes('SQLITE')) {
            return 'SQLite';
        }

        if (motor.includes('REDIS')) {
            return 'Redis';
        }

        if (motor.includes('MONGO')) {
            return 'MongoDB';
        }

        return null;
    }

    /**
     * Renderizar gráfica.
     */
    function renderDatabaseEnginesChart() {

        const chart = $('dbEnginesChart');

        if (!chart) return;

        const databases = (
            typeof appState !== 'undefined' &&
            Array.isArray(appState.bases)
        ) ? appState.bases : [];

        const counts = {};

        ENGINES.forEach(engine => {
            counts[engine.name] = 0;
        });

        let otherCount = 0;

        databases.forEach(database => {

            const engine = normalizeMotor(database.motor);

            if (engine && Object.prototype.hasOwnProperty.call(counts, engine)) {
                counts[engine]++;
            } else {
                otherCount++;
            }

        });

        const maxValue = Math.max(
            1,
            ...Object.values(counts),
            otherCount
        );

        const usedEngines = Object.values(counts)
            .filter(value => value > 0).length;

        const total = databases.length;

        if ($('dbEnginesTotal')) {
            $('dbEnginesTotal').textContent =
                `${total} ${total === 1 ? 'REGISTRO' : 'REGISTROS'}`;
        }

        if ($('dbEnginesUsed')) {
            $('dbEnginesUsed').textContent =
                `${usedEngines} / ${ENGINES.length}`;
        }

        const rows = ENGINES.map(engine => {

            const count = counts[engine.name];
            const percentage = (count / maxValue) * 100;

            return `
                <div class="db-engine-row">

                    <span class="db-engine-name">
                        ${engine.name}
                    </span>

                    <div
                        class="db-engine-track"
                        role="progressbar"
                        aria-label="${engine.name}"
                        aria-valuemin="0"
                        aria-valuemax="${maxValue}"
                        aria-valuenow="${count}">

                        <div
                            class="db-engine-fill"
                            style="
                                width: ${percentage}%;
                                background: ${engine.color};
                            ">
                        </div>

                    </div>

                    <span class="db-engine-count">
                        ${count}
                    </span>

                </div>
            `;

        });

        if (otherCount > 0) {

            const percentage = (otherCount / maxValue) * 100;

            rows.push(`
                <div class="db-engine-row">

                    <span class="db-engine-name">
                        OTROS
                    </span>

                    <div
                        class="db-engine-track"
                        role="progressbar"
                        aria-label="Otros motores"
                        aria-valuemin="0"
                        aria-valuemax="${maxValue}"
                        aria-valuenow="${otherCount}">

                        <div
                            class="db-engine-fill"
                            style="
                                width: ${percentage}%;
                                background: #64748b;
                            ">
                        </div>

                    </div>

                    <span class="db-engine-count">
                        ${otherCount}
                    </span>

                </div>
            `);
        }

        if (total === 0) {

            chart.innerHTML = `
                <div class="db-engine-empty">
                    NO HAY BASES DE DATOS REGISTRADAS.
                </div>
            `;

        } else {

            chart.innerHTML = rows.join('');

        }

        if ($('dbEnginesUpdated')) {
            $('dbEnginesUpdated').textContent =
                `ACTUALIZADO: ${new Date().toLocaleTimeString('es-VE')}`;
        }
    }

    /**
     * Exponer función para admin.js.
     */
    window.renderDatabaseEnginesChart = renderDatabaseEnginesChart;

    /**
     * Botón de actualización.
     */
    document.addEventListener('DOMContentLoaded', function () {

        const refreshButton = $('dbEnginesRefresh');

        if (refreshButton) {

            refreshButton.addEventListener('click', async function () {

                refreshButton.disabled = true;
                refreshButton.textContent = 'ACTUALIZANDO...';

                try {

                    if (typeof loadDashboardData === 'function') {
                        await loadDashboardData(false);
                    }

                    renderDatabaseEnginesChart();

                } finally {

                    refreshButton.disabled = false;
                    refreshButton.textContent = 'ACTUALIZAR';

                }

            });

        }

        renderDatabaseEnginesChart();

    });

})();
