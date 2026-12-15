<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/helpers.php';
startSecureSession();

if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
    header('Location: ../Login/index.html');
    exit;
}

$sessionUser = $_SESSION['usuario'];
$nombre = (string) ($sessionUser['nombre'] ?? '');
$apellido = (string) ($sessionUser['apellido'] ?? '');
$usuarioLogin = (string) ($sessionUser['usuario'] ?? 'ADMIN');
$roles = is_array($sessionUser['roles'] ?? null) ? $sessionUser['roles'] : ['USUARIO'];
$rolPrincipal = (string) ($roles[0] ?? 'USUARIO');
$rolesUpper = array_map('strtoupper', array_map('strval', $roles));
// El módulo Bases de Datos (y sus claves) es exclusivo del usuario ROOT.
$puedeVerBases = in_array('ROOT', $rolesUpper, true);
$puedeGestionarBases = $puedeVerBases;

$iniciales = strtoupper(
    mb_substr($nombre !== '' ? $nombre : $usuarioLogin, 0, 1) .
    mb_substr($apellido !== '' ? $apellido : '', 0, 1)
);
if ($iniciales === '') {
    $iniciales = 'CB';
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Compass Bank &amp; Trust | Contenedores</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/favicon.ico" rel="icon">
    <link rel="stylesheet" href="css/style.css?v=<?= (int) @filemtime(__DIR__ . '/css/style.css') ?>">
    <link rel="stylesheet" href="css/audit-analytics.css?v=<?= (int) @filemtime(__DIR__ . "/css/audit-analytics.css") ?>">

    <link rel="stylesheet" href="css/monitor_extra.css?v=<?= (int) @filemtime(__DIR__ . '/css/monitor_extra.css') ?>">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="css/database-engines.css?v=<?= (int) @filemtime(__DIR__ . '/css/database-engines.css') ?>">
</head>

<script>
document.addEventListener('DOMContentLoaded', function () {

    function actualizarRelojCompass() {

        const ahora = new Date();

        const fecha = new Intl.DateTimeFormat('es-ES', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        }).format(ahora).replace(/\./g, '').toUpperCase();

        const hora = new Intl.DateTimeFormat('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        }).format(ahora).toUpperCase();

        const elementoFecha = document.getElementById('compassDate');
        const elementoHora = document.getElementById('compassTime');

        if (elementoFecha) {
            elementoFecha.textContent = fecha;
        }

        if (elementoHora) {
            elementoHora.textContent = hora;
        }
    }

    actualizarRelojCompass();
    setInterval(actualizarRelojCompass, 1000);

});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const btnFullscreen = document.getElementById('btnFullscreen');
    const fullscreenIcon = document.getElementById('fullscreenIcon');

    if (!btnFullscreen) return;

    function actualizarIconoPantalla() {

        const estaCompleta = !!document.fullscreenElement;

        btnFullscreen.title = estaCompleta
            ? 'Salir de pantalla completa'
            : 'Activar pantalla completa';

        btnFullscreen.setAttribute(
            'aria-label',
            btnFullscreen.title
        );

        fullscreenIcon.innerHTML = estaCompleta
            ? `
                <path d="M8 3v5H3"></path>
                <path d="M16 3v5h5"></path>
                <path d="M3 16h5v5"></path>
                <path d="M21 16h-5v5"></path>
              `
            : `
                <path d="M8 3H5a2 2 0 0 0-2 2v3"></path>
                <path d="M16 3h3a2 2 0 0 1 2 2v3"></path>
                <path d="M21 16v3a2 2 0 0 1-2 2h-3"></path>
                <path d="M3 16v3a2 2 0 0 0 2 2h3"></path>
              `;
    }

    btnFullscreen.addEventListener('click', async function () {

        try {
            if (!document.fullscreenElement) {
                await document.documentElement.requestFullscreen();
            } else {
                await document.exitFullscreen();
            }
        } catch (error) {
            console.error('Error al cambiar pantalla completa:', error);
        }

    });

    document.addEventListener('fullscreenchange', actualizarIconoPantalla);

    actualizarIconoPantalla();

});
</script>
<body class="admin-body">
    <div class="glitch-overlay" id="glitchOverlay"></div>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <img src="img/logo-COMPASS.png" alt="Compass Bank"
                    onerror="this.src='img/logo.png';this.onerror=function(){this.style.display='none';document.getElementById('brandHexFallback').style.display='block';}">
                <div class="brand-hex" id="brandHexFallback" style="display:none">⬡</div>
            </div>
            <div class="brand-info">
                <span class="brand-name">
                    <h6>COMPASS BANK &amp; TRUST</h6>
                </span>
                <div class="brand-sub-wrapper">
                    <span class="brand-sub"><span class="v-label">Contenedores</span> : 2.0</span>
                </div>
            </div>
        </div>

        <div class="sidebar-status">
            <div class="status-btn">
                <span class="status-dot"></span>
                <span class="status-text">SISTEMA ACTIVO</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">
                <h4>[$ MÓDULOS ]</h4>
            </div>

            <a href="#" class="nav-item active" data-section="dashboard">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                    <path d="M1 6v9h5V9h4v6h5V6L8 1z" />
                </svg>
                <span>Principal</span>
                <div class="nav-indicator"></div>
            </a>

            <a href="#" class="nav-item" data-section="usuarios">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                    <path d="M8 8a3 3 0 100-6 3 3 0 000 6zM14 14s1 0 1-1-1-4-7-4-7 3-7 4 1 1 1 1h12z" />
                </svg>
                <span>Usuarios</span>
                <span class="nav-badge" id="badgeUsuarios">0</span>
                <div class="nav-indicator"></div>
            </a>

            <a href="#" class="nav-item" data-section="servidores">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                    <path
                        d="M1 2a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1V2zM1 7a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1V7zM1 12a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1v-2z" />
                </svg>
                <span>Servidores</span>
                <span class="nav-badge" id="badgeServidores">0</span>
                <div class="nav-indicator"></div>
            </a>

            <?php if ($puedeVerBases): ?>
            <a href="#" class="nav-item" data-section="basesdatos">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                    <path d="M8 1C4.13 1 1 2.12 1 3.5v9C1 13.88 4.13 15 8 15s7-1.12 7-2.5v-9C15 2.12 11.87 1 8 1zm0 1c3.2 0 5.5.85 6 1.5-.5.65-2.8 1.5-6 1.5s-5.5-.85-6-1.5C2.5 2.85 4.8 2 8 2zM2 6.1C3.3 6.7 5.5 7 8 7s4.7-.3 6-.9V8c-.5.65-2.8 1.5-6 1.5S2.5 8.65 2 8V6.1zm0 4C3.3 10.7 5.5 11 8 11s4.7-.3 6-.9V12c-.5.65-2.8 1.5-6 1.5S2.5 12.65 2 12v-1.9z" />
                </svg>
                <span>Bases de Datos</span>
                <span class="nav-badge" id="badgeBases">0</span>
                <div class="nav-indicator"></div>
            </a>
            <?php endif; ?>

            <a href="#" class="nav-item" data-section="auditoria">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                    <path d="M8 1L2 3v5c0 3.5 2.5 6.7 6 7.9C11.5 14.7 14 11.5 14 8V3L8 1z" />
                </svg>
                <span>Auditoría</span>
                <span class="nav-badge" id="badgeAuditoria">0</span>
                <div class="nav-indicator"></div>
            </a>

            <div class="nav-section-label">// SESIÓN</div>

            <a href="../api/logout.php" class="nav-item nav-logout">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                    <path
                        d="M10 12.5a.5.5 0 01-.5.5h-8a.5.5 0 01-.5-.5v-9a.5.5 0 01.5-.5h8a.5.5 0 01.5.5v2a.5.5 0 001 0v-2A1.5 1.5 0 009.5 2h-8A1.5 1.5 0 000 3.5v9A1.5 1.5 0 001.5 14h8a1.5 1.5 0 001.5-1.5v-2a.5.5 0 00-1 0v2z" />
                    <path
                        d="M15.854 8.354a.5.5 0 000-.708l-3-3a.5.5 0 10-.708.708L14.293 7.5H5.5a.5.5 0 000 1h8.793l-2.147 2.146a.5.5 0 00.708.708l3-3z" />
                </svg>
                <span>Cerrar</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sys-info">
                <span class="sys-line">BD: <span class="sys-val">COMPASS_BANK</span></span>
                <span class="sys-line">USUARIO: <span class="sys-val"><?= e(strtoupper($usuarioLogin)) ?></span></span>
                <span class="sys-line">ROL: <span class="sys-val"><?= e($rolPrincipal) ?></span></span>
            </div>
        </div>
    </aside>

    <div class="main-wrap" id="mainWrap">

        <!-- ── TOPBAR ── -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" id="sidebarToggle" aria-label="Minimizar menú">
                    <span></span><span></span><span></span>
                </button>
                <div class="breadcrumb">


                     <button class="btn btn-sm" style="background: transparent; border: 1px solid #ec5b5b; color: #ec5b5b;; padding: 6px 4px; border-radius: 4px; cursor: pointer;">
                        <span><h3>DEPARTAMENTO TECNOLOGIA</h3></span>
                    </button>

                    <button class="btn btn-outline btn-sm" onclick="goToSection('auditoria')">CONTENEDORES</button>

                    <button class="btn btn-sm" style="background: transparent; border: 1px solid #5ca6dc; color: #5ca6dc; padding: 6px 4px; border-radius: 4px; cursor: pointer;">
                        <span><h3>COMPASS BANK &amp; TRUST</h3></span>
                    </button>
                </div>
            </div>

            <div class="topbar-center">
                <div class="topbar-search">
                    <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor">
                        <path
                            d="M11.742 10.344a6.5 6.5 0 10-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 001.415-1.414l-3.85-3.85a1.007 1.007 0 00-.115-.099zm-5.242 1.656a5.5 5.5 0 110-11 5.5 5.5 0 010 11z" />
                    </svg>
                    <input type="text" id="globalSearch" placeholder="BUSCAR_EN_MÓDULO..." autocomplete="off">
                </div>
            </div>
            <div class="topbar-clock" title="Fecha y hora actual">
    <span id="compassDate">15 DIC 2026</span>
    <strong id="compassTime">02:59:32 PM</strong>
</div>

            <div class="topbar-right">
               
<!-- ACTUALIZAR -->
<button
    type="button"
    class="topbar-btn"
    id="btnRefresh"
    title="Actualizar información"
    aria-label="Actualizar información"
    onclick="loadDashboardData(true)">

    <svg width="18" height="18" viewBox="0 0 24 24"
         fill="none" stroke="currentColor"
         stroke-width="2" stroke-linecap="round"
         stroke-linejoin="round">
        <path d="M20 7v5h-5"></path>
        <path d="M4 17v-5h5"></path>
        <path d="M5.64 9A8 8 0 0 1 19 7l1 5"></path>
        <path d="M4 12l1 5a8 8 0 0 0 13.36-2"></path>
    </svg>
</button>

<!-- PANTALLA COMPLETA -->
<button
    type="button"
    class="topbar-btn"
    id="btnFullscreen"
    title="Activar pantalla completa"
    aria-label="Activar pantalla completa">

    <svg id="fullscreenIcon" width="18" height="18"
         viewBox="0 0 24 24"
         fill="none" stroke="currentColor"
         stroke-width="2" stroke-linecap="round"
         stroke-linejoin="round">
        <path d="M8 3H5a2 2 0 0 0-2 2v3"></path>
        <path d="M16 3h3a2 2 0 0 1 2 2v3"></path>
        <path d="M21 16v3a2 2 0 0 1-2 2h-3"></path>
        <path d="M3 16v3a2 2 0 0 0 2 2h3"></path>
    </svg>
</button>
                
<details class="topbar-user-menu">

    <summary class="topbar-user">

        <div class="user-avatar">
            <?= e($iniciales) ?>
        </div>

        <div class="user-info">
            <span class="user-name">
                <?= e(strtoupper($usuarioLogin)) ?>
            </span>
            <span class="user-role">
                <?= e($rolPrincipal) ?>
            </span>
        </div>

        <span class="user-menu-arrow">⌄</span>

    </summary>

    <div class="user-dropdown">

        <div class="user-dropdown-header">
            <div class="user-dropdown-avatar">
                <?= e($iniciales) ?>
            </div>

            <div>
                <strong><?= e(strtoupper($usuarioLogin)) ?></strong>
                <span><?= e($rolPrincipal) ?></span>
            </div>
        </div>

        <div class="user-dropdown-divider"></div>

        <div class="user-dropdown-info">

            <span>INFORMACIÓN DE LA CUENTA</span>

            <div>
                <small>USUARIO</small>
                <strong><?= e($usuarioLogin) ?></strong>
            </div>

            <div>
                <small>PERFIL DE ACCESO</small>
                <strong><?= e($rolPrincipal) ?></strong>
            </div>

            <div>
                <small>BASE DE DATOS</small>
                <strong>COMPASS_BANK</strong>
            </div>

            <div class="user-session-status">
                <span class="session-indicator"></span>
                SESIÓN ACTIVA
            </div>

        </div>

        <div class="user-dropdown-divider"></div>

        <a href="../api/logout.php" class="user-logout">
            <span>↪</span>
            CERRAR SESIÓN
        </a>

    </div>

</details>

            </div>
        </header>

        <!-- ── CONTENT ── -->
        <main class="content">

            <!-- ═══════ MÓDULO: PRINCIPAL ═══════ -->
            <section class="section active" id="sec-dashboard">

                <div class="section-header">
                    <div>
                        <button class="btn btn-sm" style="background: transparent; border: 1px solid #eee026; color: #eee026; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                            <span><h3>PRINCIPAL</h3></span>
                        </button>
                        Vista general del sistema — Base de datos compass_bank
                    </div>
                </div>

                <!-- STAT CARDS -->
                <div class="stat-grid">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 8a3 3 0 100-6 3 3 0 000 6zM14 14s1 0 1-1-1-4-7-4-7 3-7 4 1 1 1 1h12z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">USUARIOS ACTIVOS</span>
                            <span class="stat-value" id="statUsuarios" data-target="0">0</span>
                            <span class="stat-delta up" id="statUsuariosSub">MySQL</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-red">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path
                                    d="M1 2a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1V2zM1 7a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1V7z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">SERVIDORES</span>
                            <span class="stat-value" id="statServidores" data-target="0">0</span>
                            <span class="stat-delta up" id="statServidoresSub">DEV / PROD</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-cyan">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path
                                    d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5 8 5.961 14.154 3.5 8.186 1.113zM15 4.239l-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923l6.5 2.6z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">CONTENEDORES</span>
                            <span class="stat-value" id="statContenedores" data-target="0">0</span>
                            <span class="stat-delta up" id="statContenedoresSub">DOCKER / PODMAN</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-yellow">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1L2 3v5c0 3.5 2.5 6.7 6 7.9C11.5 14.7 14 11.5 14 8V3L8 1z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">EVENTOS AUDITORÍA</span>
                            <span class="stat-value" id="statOperaciones" data-target="0">0</span>
                            <span class="stat-delta up">HISTORIAL</span>
                        </div>
                    </div>
                </div>

                <!-- PANELES: INFRAESTRUCTURA / EVENTOS / HTOP / (PING + TRÁFICO + CONTENEDORES) -->
                <div class="dashboard-overview-grid">

                    <!-- RESUMEN INFRAESTRUCTURA -->
                    <div class="table-card">
                        <div class="table-header">
                            <div class="table-title">
                                <span>RESUMEN INFRAESTRUCTURA</span>
                            </div>
                            <button class="btn btn-outline btn-sm" onclick="goToSection('servidores')">VER_SERVIDORES</button>
                        </div>
                        <div class="env-summary-list" id="envSummaryList"></div>
                    </div>

                    <!-- ÚLTIMOS EVENTOS -->
                    <div class="table-card">
                        <div class="table-header">
                            <div class="table-title">
                                <span>ÚLTIMOS EVENTOS</span>
                            </div>
                            <button class="btn btn-outline btn-sm" onclick="goToSection('auditoria')">VER_AUDITORÍA</button>
                        </div>
                        <div class="table-wrap">
                            <table class="cyber-table">
                                <thead>
                                    <tr>
                                        <th>USUARIO</th>
                                        <th>ACCIÓN</th>
                                        <th>RESULTADO</th>
                                        <th>FECHA</th>
                                    </tr>
                                </thead>
                                <tbody id="recentAuditBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- MONITOR DEL EQUIPO (HTOP) -->
                    <div class="table-card">
                        <div class="table-header">
                            <div class="table-title">
                                <span>MONITOR EQUIPO </span>
                            </div>
                            <span class="table-count" id="htopUptime">uptime: --</span>
                        </div>
                        <div class="mon-body">
                            <div class="mon-bar-row"><span>CPU</span><div class="mon-bar"><div id="barCpu"></div></div><b id="valCpu">0%</b></div>
                            <div class="mon-bar-row"><span>MEM</span><div class="mon-bar"><div id="barMem"></div></div><b id="valMem">0%</b></div>
                            <div class="mon-bar-row"><span>SWAP</span><div class="mon-bar"><div id="barSwap"></div></div><b id="valSwap">0%</b></div>
                            <div class="mon-meta">LOAD: <span id="htopLoad">--</span> · PROCESOS: <span id="htopTasks">--</span></div>
                        </div>
                        <div class="table-wrap">
                            <table class="cyber-table">
                                <thead>
                                    <tr>
                                        <th>PID</th>
                                        <th>USUARIO</th>
                                        <th>CPU%</th>
                                        <th>MEM%</th>
                                        <th>COMANDO</th>
                                    </tr>
                                </thead>
                                <tbody id="htopBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- COLUMNA DERECHA: PING + TRÁFICO DE RED + CONTENEDORES -->
                    <div class="dash-col">

                        <!-- CONEXIÓN DE RED (PING) -->
                        <div class="table-card">
                            <div class="table-header">
                                <div class="table-title">
                                    <span>CONEXIÓN RED</span>
                                </div>
                                <span class="table-count" id="pingStamp">--</span>
                            </div>
                            <div class="table-wrap">
                                <table class="cyber-table">
                                    <thead>
                                        <tr>
                                            <th>DESTINO</th>
                                            <th>IP</th>
                                            <th>LATENCIA</th>
                                            <th>ESTADO</th>
                                        </tr>
                                    </thead>
                                    <tbody id="pingBody"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TRÁFICO DE RED EN TIEMPO REAL -->
                        <div class="table-card">
                            <div class="table-header">
                                <div class="table-title">
                                    <span>TRÁFICO DE RED</span>
                                </div>
                                <span class="table-count" id="netStamp">midiendo...</span>
                            </div>
                            <div class="net-body">
                                <div class="net-rates">
                                    <div class="net-rate"><span>▼ DESCARGA</span><b class="net-rx" id="netRx">0 B/s</b></div>
                                    <div class="net-rate"><span>▲ SUBIDA</span><b class="net-tx" id="netTx">0 B/s</b></div>
                                </div>
                                <svg class="net-spark" id="netSpark" viewBox="0 0 300 60" preserveAspectRatio="none"></svg>
                            </div>
                        </div>

                        <!-- CONTENEDORES EN VIVO -->
                        <div class="table-card">
                            <div class="table-header">
                                <div class="table-title">
                                    <span>CONTENEDORES EN VIVO</span>
                                </div>
                                <span class="table-count" id="ctCount">--</span>
                            </div>
                            <div class="table-wrap ct-scroll">
                                <table class="cyber-table">
                                    <thead>
                                        <tr>
                                            <th>NOMBRE</th>
                                            <th>ESTADO</th>
                                            <th>CPU%</th>
                                            <th>MEM%</th>
                                        </tr>
                                    </thead>
                                    <tbody id="ctBody"></tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                </div>

            </section>

            <!-- ═══════ MÓDULO: USUARIOS ═══════ -->
            <section class="section" id="sec-usuarios">
                <div class="section-header">
                    <div>
                        <button class="btn btn-sm" style="background: transparent; border: 1px solid #eee026; color: #eee026; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                            <h3>USUARIOS</h3>
                        </button>
                    </div>
                        <?php if (in_array('ROOT', array_map('strtoupper', $roles), true) || in_array('ADMINISTRADOR', array_map('strtoupper', $roles), true)): ?>
                    <button class="btn btn-sm" style="background: transparent; border: 1px solid #49b6e1; color: #49b6e1; padding: 7px 10px; border-radius: 4px; cursor: pointer;" onclick="openCreateUserModal()">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                            <path
                                d="M8 4a.5.5 0 01.5.5v3h3a.5.5 0 010 1h-3v3a.5.5 0 01-1 0v-3h-3a.5.5 0 010-1h3v-3A.5.5 0 018 4z" />
                        </svg>
                        NUEVO USUARIO
                    </button>
                    <?php endif; ?>
                </div>

                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">
                            <button class="btn btn-sm" style="background: transparent; border: 1px solid #49b6e1; color: #49b6e1; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                                <span>MODULO USUARIOS</span>
                            </button>
                            <span class="table-count" id="tableCount">0 registros</span>
                        </div>
                        <div class="table-actions">
                            <div class="search-wrap">
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                    <path
                                        d="M11.742 10.344a6.5 6.5 0 10-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 001.415-1.414l-3.85-3.85a1.007 1.007 0 00-.115-.099zm-5.242 1.656a5.5 5.5 0 110-11 5.5 5.5 0 010 11z" />
                                </svg>
                                <input type="text" id="usersSearch" placeholder="FILTRAR USUARIOS" autocomplete="off">
                            </div>
                            <button class="btn btn-outline btn-sm" onclick="exportData()">
                                <svg width="11" height="11" viewBox="0 0 16 16" fill="currentColor">
                                    <path
                                        d="M.5 9.9a.5.5 0 01.5.5v2.5a1 1 0 001 1h12a1 1 0 001-1v-2.5a.5.5 0 011 0v2.5a2 2 0 01-2 2H2a2 2 0 01-2-2v-2.5a.5.5 0 01.5-.5z" />
                                    <path
                                        d="M7.646 11.854a.5.5 0 00.708 0l3-3a.5.5 0 00-.708-.708L8.5 10.293V1.5a.5.5 0 00-1 0v8.793L5.354 8.146a.5.5 0 10-.708.708l3 3z" />
                                </svg>
                                EXPORTAR
                            </button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="cyber-table" id="mainTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>USUARIO</th>
                                    <th>NOMBRE</th>
                                    <th>CORREO</th>
                                    <th>ROL</th>
                                    <th>ESTADO</th>
                                    <th>ÚLTIMO_ACCESO</th>
                                    <th>ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- TARJETAS DE RESUMEN DE USUARIOS -->
                <div class="stat-grid" style="margin-top: 16px;">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 8a3 3 0 100-6 3 3 0 000 6zM14 14s1 0 1-1-1-4-7-4-7 3-7 4 1 1 1 1h12z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">USUARIOS REGISTRADOS</span>
                            <span class="stat-value" id="uStatTotal">0</span>
                            <span class="stat-delta up">registrados</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-yellow">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1L2 3v5c0 3.5 2.5 6.7 6 7.9C11.5 14.7 14 11.5 14 8V3L8 1z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">ADMINISTRADORES</span>
                            <span class="stat-value" id="uStatAdmin">0</span>
                            <span class="stat-delta up">con acceso total</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-cyan">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M13.854 3.646a.5.5 0 010 .708l-7 7a.5.5 0 01-.708 0l-3.5-3.5a.5.5 0 11.708-.708L6.5 10.293l6.646-6.647a.5.5 0 01.708 0z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">ACTIVOS</span>
                            <span class="stat-value" id="uStatActivos">0</span>
                            <span class="stat-delta up">habilitados</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-red">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1a3 3 0 00-3 3v3H4a1 1 0 00-1 1v6a1 1 0 001 1h8a1 1 0 001-1V8a1 1 0 00-1-1h-1V4a3 3 0 00-3-3zm2 6H6V4a2 2 0 114 0v3z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">BLOQUEADOS</span>
                            <span class="stat-value" id="uStatBloq">0</span>
                            <span class="stat-delta up">sin acceso</span>
                        </div>
                    </div>
                </div>

                <!-- TRÁFICO DE RED - MÓDULO USUARIOS -->
                <div class="table-card users-network-card" style="margin-top: 16px; width: 100%;">
                    <div class="table-header">
                        <div class="table-title">
                            <span>TRÁFICO DE RED</span>
                        </div>
                        <span class="table-count" id="usersNetStamp">midiendo...</span>
                    </div>
                    <div class="net-body">
                        <div class="net-rates">
                            <div class="net-rate">
                                <span>▼ DESCARGA</span>
                                <b class="net-rx" id="usersNetRx">0 B/s</b>
                            </div>
                            <div class="net-rate">
                                <span>▲ SUBIDA</span>
                                <b class="net-tx" id="usersNetTx">0 B/s</b>
                            </div>
                        </div>
                        <svg class="net-spark" id="usersNetSpark" viewBox="0 0 300 60" preserveAspectRatio="none"></svg>
                    </div>
                </div>
            </section>

            <!-- ═══════ MÓDULO: SERVIDORES ═══════ -->
            <section class="section" id="sec-servidores">
                <div class="section-header">
                    <div>
                        <button class="btn btn-sm" style="background: transparent; border: 1px solid #eee026; color: #eee026; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                            <h3>SERVIDORES</h3>
                        </button>
                    </div>
          <?php if ($puedeVerBases): ?>
    <button
        class="btn btn-sm"
        style="background: transparent; border: 1px solid var(--neon-green); color: var(--neon-green); padding: 7px 10px; border-radius: 4px; cursor: pointer;"
        onclick="openCreateServerModal()">

        <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
            <path d="M8 4a.5.5 0 01.5.5v3h3a.5.5 0 010 1h-3v3a.5.5 0 01-1 0v-3h-3a.5.5 0 010-1h3v-3A.5.5 0 018 4z"/>
        </svg>

        NUEVO SERVIDOR
    </button>
<?php endif; ?>
                </div>

                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">
                            <button class="btn btn-sm" style="background: transparent; border: 1px solid #49b6e1; color: #49b6e1; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                                <span>MODULO SERVIDORES</span>
                            </button>
                            <span class="table-count" id="serversCount">0 registros</span>
                        </div>
                        <div class="table-actions">
                            <div class="search-wrap">
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                    <path
                                        d="M11.742 10.344a6.5 6.5 0 10-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 001.415-1.414l-3.85-3.85a1.007 1.007 0 00-.115-.099zm-5.242 1.656a5.5 5.5 0 110-11 5.5 5.5 0 010 11z" />
                                </svg>
                                <input type="text" id="serversSearch" placeholder="FILTRAR_SERVIDORES..." autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="cyber-table" id="serversTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>AMBIENTE</th>
                                    <th>NOMBRE</th>
                                    <th>IP</th>
                                    <th>SSH</th>
                                    <th>CONTENEDORES</th>
                                    <th>ESTADO</th>
                                    <th>ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody id="serversTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- TARJETAS DE RESUMEN DE SERVIDORES -->
                <div class="stat-grid" style="margin-top: 16px;">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-cyan">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M1 2a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1V2zM1 7a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1V7zM1 12a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H2a1 1 0 01-1-1v-2z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">SERVIDORES REGISTRADOS</span>
                            <span class="stat-value" id="sStatTotal">0</span>
                            <span class="stat-delta up">registrados</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M13.854 3.646a.5.5 0 010 .708l-7 7a.5.5 0 01-.708 0l-3.5-3.5a.5.5 0 11.708-.708L6.5 10.293l6.646-6.647a.5.5 0 01.708 0z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">ACTIVOS</span>
                            <span class="stat-value" id="sStatActivos">0</span>
                            <span class="stat-delta up">en operación</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-yellow">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1L2 3v5c0 3.5 2.5 6.7 6 7.9C11.5 14.7 14 11.5 14 8V3L8 1z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">MANTENIMIENTO</span>
                            <span class="stat-value" id="sStatMant">0</span>
                            <span class="stat-delta up">en revisión</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-red">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1a3 3 0 00-3 3v3H4a1 1 0 00-1 1v6a1 1 0 001 1h8a1 1 0 001-1V8a1 1 0 00-1-1h-1V4a3 3 0 00-3-3zm2 6H6V4a2 2 0 114 0v3z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">INACTIVOS</span>
                            <span class="stat-value" id="sStatInact">0</span>
                            <span class="stat-delta up">fuera de servicio</span>
                        </div>
                    </div>
                </div>

                <!-- MONITOR EQUIPO: CPU / MEM / SWAP -->
                <div class="table-card" style="margin-top: 16px;">
                    <div class="table-header">
                        <div class="table-title">
                            <span>MONITOR EQUIPO</span>
                        </div>
                        <span class="table-count" id="serverMonitorStamp">esperando datos...</span>
                    </div>
                    <div class="mon-body">
                        <div class="mon-bar-row">
                            <span>CPU</span>
                            <div class="mon-bar"><div id="serverBarCpu"></div></div>
                            <b id="serverValCpu">0%</b>
                        </div>
                        <div class="mon-bar-row">
                            <span>MEM</span>
                            <div class="mon-bar"><div id="serverBarMem"></div></div>
                            <b id="serverValMem">0%</b>
                        </div>
                        <div class="mon-bar-row">
                            <span>SWAP</span>
                            <div class="mon-bar"><div id="serverBarSwap"></div></div>
                            <b id="serverValSwap">0%</b>
                        </div>
                    </div>
                </div>
            </section>




            
            

            <!-- ═══════ MÓDULO: BASES DE DATOS ═══════ -->
            <?php if ($puedeVerBases): ?>
            <section class="section" id="sec-basesdatos">
                <div class="section-header">
                    <div>
                        <button class="btn btn-sm" style="background: transparent; border: 1px solid #b388ff; color: #b388ff; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                            <h3>BASES DE DATOS</h3>
                        </button>
                    </div>
                   





<?php if ($puedeVerBases): ?>
    <button
        class="btn btn-sm"
        style="background: transparent; border: 1px solid var(--neon-green); color: var(--neon-green); padding: 7px 10px; border-radius: 4px; cursor: pointer;"
        onclick="openCreateBaseModal()">

        <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
            <path d="M8 4a.5.5 0 01.5.5v3h3a.5.5 0 010 1h-3v3a.5.5 0 01-1 0v-3h-3a.5.5 0 010-1h3v-3A.5.5 0 018 4z"/>
        </svg>

         NUEVA BASE DE DATOS
    </button>
<?php endif; ?>
                </div>

                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">
                            <button class="btn btn-sm" style="background: transparent; border: 1px solid #49b6e1; color: #49b6e1; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                                <span>MODULO BASES DE DATOS</span>
                            </button>
                            <span class="table-count" id="basesCount">0 registros</span>
                        </div>
                        <div class="table-actions">
                            <div class="search-wrap">
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                    <path d="M11.742 10.344a6.5 6.5 0 10-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 001.415-1.414l-3.85-3.85a1.007 1.007 0 00-.115-.099zm-5.242 1.656a5.5 5.5 0 110-11 5.5 5.5 0 010 11z" />
                                </svg>
                                <input type="text" id="basesSearch" placeholder="FILTRAR_BASES_DE_DATOS..." autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="cyber-table" id="basesTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>SISTEMA</th>
                                    <th>AMBIENTE</th>
                                    <th>BASE DE DATOS</th>
                                    <th>MOTOR</th>
                                    <th>IP:PUERTO</th>
                                    <th>USUARIO</th>
                                    <th>ESTADO</th>
                                    <th>ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody id="basesTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- TARJETAS DE RESUMEN DE BASES DE DATOS -->
                <div class="stat-grid" style="margin-top: 16px;">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-cyan">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1C4.13 1 1 2.12 1 3.5v9C1 13.88 4.13 15 8 15s7-1.12 7-2.5v-9C15 2.12 11.87 1 8 1zm0 1c3.2 0 5.5.85 6 1.5-.5.65-2.8 1.5-6 1.5s-5.5-.85-6-1.5C2.5 2.85 4.8 2 8 2z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">BASES REGISTRADAS</span>
                            <span class="stat-value" id="bStatTotal">0</span>
                            <span class="stat-delta up">en inventario</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M13.854 3.646a.5.5 0 010 .708l-7 7a.5.5 0 01-.708 0l-3.5-3.5a.5.5 0 11.708-.708L6.5 10.293l6.646-6.647a.5.5 0 01.708 0z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">ACTIVAS</span>
                            <span class="stat-value" id="bStatActivas">0</span>
                            <span class="stat-delta up">en operación</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-yellow">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1L2 3v5c0 3.5 2.5 6.7 6 7.9C11.5 14.7 14 11.5 14 8V3L8 1z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">MOTORES DISTINTOS</span>
                            <span class="stat-value" id="bStatMotores">0</span>
                            <span class="stat-delta up">tecnologías</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-red">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1a3 3 0 00-3 3v3H4a1 1 0 00-1 1v6a1 1 0 001 1h8a1 1 0 001-1V8a1 1 0 00-1-1h-1V4a3 3 0 00-3-3zm2 6H6V4a2 2 0 114 0v3z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">SISTEMAS CON BD</span>
                            <span class="stat-value" id="bStatSistemas">0</span>
                            <span class="stat-delta up">sistemas distintos</span>
                        </div>
                    </div>


                    
                </div>


                
<!-- =====================================================
     DATABASE ACTIVITY MONITOR
     COMPASS BANK & TRUST
     ===================================================== -->

<!-- =====================================================
     MANEJADORES DE BASES DE DATOS
     COMPASS BANK & TRUST
     ===================================================== -->

<div class="table-card db-engines-panel">

    <div class="table-header">

        <div class="table-title">
            <span>MANEJADORES DE BASES DE DATOS</span>

            <span class="table-count" id="dbEnginesTotal">
                0 REGISTROS
            </span>
        </div>

        <div class="table-actions">

            <button
                type="button"
                class="btn btn-outline btn-sm"
                id="dbEnginesRefresh">
                ACTUALIZAR
            </button>

        </div>

    </div>

    <div class="db-engines-content">

        <!-- ENCABEZADO -->

        <div class="db-engines-heading">

            <div>

                <span class="db-engines-overline">
                    DATABASE INVENTORY
                </span>

                <h4>
                    DISTRIBUCIÓN POR MOTOR
                </h4>

                <p>
                    Bases de datos registradas en el inventario institucional.
                </p>

            </div>

            <div class="db-engines-summary">

                <span>
                    MOTORES UTILIZADOS
                </span>

                <strong id="dbEnginesUsed">
                    0 / 6
                </strong>

            </div>

        </div>

        <!-- GRÁFICA DE MOTORES -->

        <div
            class="db-engines-chart"
            id="dbEnginesChart">

            <div class="db-engine-empty">
                CARGANDO INFORMACIÓN DEL INVENTARIO...
            </div>

        </div>

        <!-- PIE DEL PANEL -->

        <div class="db-engines-footer">

            <span>
                <span class="db-engines-indicator"></span>
                INFORMACIÓN DEL INVENTARIO DE BASES DE DATOS
            </span>

            <span id="dbEnginesUpdated">
                ESPERANDO DATOS...
            </span>

        </div>

    </div>

</div>

            <?php endif; ?>

</section>

            <!-- ═══════ MÓDULO: AUDITORÍA ═══════ -->
            <section class="section" id="sec-auditoria">
                <div class="section-header">
                    <div>
                        <button class="btn btn-sm" style="background: transparent; border: 1px solid #eee026; color: #eee026; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                            <h3>AUDITORIA</h3>
                        </button>
                    </div>
                </div>

                <div class="table-card">
                    <div class="table-header">
                        <div class="table-title">
                            <button class="btn btn-sm" style="background: transparent; border: 1px solid #49b6e1; color: #49b6e1; padding: 7px 10px; border-radius: 4px; cursor: pointer;">
                                <span>MODULO AUDITORIA</span>
                            </button>
                            <span class="table-count" id="auditCount">0 registros</span>
                        </div>
                        <div class="table-actions">
                            <div class="search-wrap">
                                <svg width="12" height="12" viewBox="0 0 16 16" fill="currentColor">
                                    <path
                                        d="M11.742 10.344a6.5 6.5 0 10-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 001.415-1.414l-3.85-3.85a1.007 1.007 0 00-.115-.099zm-5.242 1.656a5.5 5.5 0 110-11 5.5 5.5 0 010 11z" />
                                </svg>
                                <input type="text" id="auditSearch" placeholder="FILTRAR_EVENTOS..." autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="cyber-table" id="auditTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>FECHA</th>
                                    <th>USUARIO</th>
                                    <th>ACCIÓN</th>
                                    <th>DESCRIPCIÓN</th>
                                    <th>RESULTADO</th>
                                    <th>ORIGEN_IP</th>
                                </tr>
                            </thead>
                            <tbody id="auditTableBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- TARJETAS DE RESUMEN DE AUDITORÍA -->
                <div class="stat-grid" style="margin-top: 16px;">
                    <div class="stat-card">
                        <div class="stat-icon stat-icon-cyan">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1L2 3v5c0 3.5 2.5 6.7 6 7.9C11.5 14.7 14 11.5 14 8V3L8 1z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">EVENTOS REGISTRADOS</span>
                            <span class="stat-value" id="aStatTotal">0</span>
                            <span class="stat-delta up">en el historial</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-green">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M13.854 3.646a.5.5 0 010 .708l-7 7a.5.5 0 01-.708 0l-3.5-3.5a.5.5 0 11.708-.708L6.5 10.293l6.646-6.647a.5.5 0 01.708 0z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">EXITOSOS</span>
                            <span class="stat-value" id="aStatOk">0</span>
                            <span class="stat-delta up">operaciones correctas</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-red">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 1a7 7 0 100 14A7 7 0 008 1zm3.354 9.646a.5.5 0 01-.708.708L8 8.707l-2.646 2.647a.5.5 0 01-.708-.708L7.293 8 4.646 5.354a.5.5 0 11.708-.708L8 7.293l2.646-2.647a.5.5 0 01.708.708L8.707 8l2.647 2.646z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">FALLIDOS</span>
                            <span class="stat-value" id="aStatFail">0</span>
                            <span class="stat-delta up">con errores</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon stat-icon-yellow">
                            <svg width="20" height="20" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M8 3.5a.5.5 0 00-1 0V9a.5.5 0 00.252.434l3.5 2a.5.5 0 00.496-.868L8 8.71V3.5z" />
                                <path d="M8 16A8 8 0 108 0a8 8 0 000 16zm7-8A7 7 0 111 8a7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <div class="stat-body">
                            <span class="stat-label">EVENTOS HOY</span>
                            <span class="stat-value" id="aStatHoy">0</span>
                            <span class="stat-delta up">registrados hoy</span>
                        </div>
                    </div>
                </div>

                                <!-- AUDIT ANALYTICS -->
                <div class="audit-analytics" id="auditAnalytics">
                    <div class="audit-analytics-header">
                        <div>
                            <span class="audit-analytics-kicker">SYSTEM INTELLIGENCE</span>
                            <h3>ANÁLISIS DE ACTIVIDAD</h3>
                            <p>Comportamiento y distribución de las operaciones del sistema.</p>
                        </div>
                        <div class="audit-analytics-live">
                            <span></span> MONITOREO DE AUDITORÍA
                        </div>
                    </div>

                    <div class="audit-analytics-panels">
                        <div class="audit-analytics-panel">
                            <h4>OPERACIONES POR TIPO</h4>
                            <div id="analyticsActions" class="audit-actions-chart">
                                <div class="audit-chart-empty">ESPERANDO REGISTROS DE AUDITORÍA...</div>
                            </div>
                        </div>
                        <div class="audit-analytics-panel">
                            <h4>EVOLUCIÓN DE EVENTOS · ÚLTIMOS 7 DÍAS</h4>
                            <div id="analyticsTimeline" class="audit-timeline-chart">
                                <div class="audit-chart-empty">ESPERANDO REGISTROS DE AUDITORÍA...</div>
                            </div>
                        </div>
                    </div>

                    <div class="audit-analytics-footer">
                        <span><i></i> FUENTE: REGISTROS DE AUDITORÍA</span>
                        <span id="analyticsUpdated">ESPERANDO DATOS...</span>
                    </div>
                </div>
            </section>
 <!-- ═══════ MÓDULO: AUDITORÍA ═══════ -->



        </main>

        <!-- ── FOOTER RESPONSIVE ── -->
        <footer class="app-footer">
            <div class="app-footer-left">
                <span class="app-footer-brand">COMPASS BANK &amp; TRUST</span>
                <span>·</span>
                <span>TODOS LOS DERECHOS RESERVADOS 2026</span>
            </div>
            <div class="app-footer-right">
                <span>DEPARTAMENTO DE TECNOLOGÍA</span>
                <span>·</span>
                <span class="app-footer-tag">[MYSQL::COMPASS_BANK]</span>
            </div>
        </footer>
    </div>

    <!-- ═══════════════════════════════ MODAL: CREAR / EDITAR USUARIO -->
    <div class="modal-overlay" id="modalCreate" onclick="closeOnOverlay(event, 'modalCreate')">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-terminal-btns">
                    <span class="mtb mtb-red" onclick="closeModal('modalCreate')"></span>
                    <span class="mtb mtb-yellow"></span>
                    <span class="mtb mtb-green"></span>
                </div>
                <span class="modal-title" id="modalCreateTitle">NUEVO USUARIO</span>
            </div>
            <div class="modal-body">
                <form id="formCreate" novalidate>
                    <input type="hidden" id="editId">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; NOMBRE</label>
                            <input type="text" id="fNombre" class="form-input" placeholder="Usuario" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; APELLIDO</label>
                            <input type="text" id="fApellido" class="form-input" placeholder="Usuario" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; USUARIO</label>
                            <input type="text" id="fUsername" class="form-input" placeholder="djimenez" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; CORREO</label>
                            <input type="email" id="fEmail" class="form-input" placeholder="usuario@compass-bank.com" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; ROL</label>
                            <select id="fRol" class="form-input form-select"></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; ESTADO</label>
                            <select id="fEstado" class="form-input form-select">
                                <option value="ACTIVO">ACTIVO</option>
                                <option value="INACTIVO">INACTIVO</option>
                                <option value="BLOQUEADO">BLOQUEADO</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" id="fPasswordLabel">&gt; CONTRASEÑA</label>
                        <input type="password" id="fPassword" class="form-input" placeholder="Mínimo 6 caracteres">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="closeModal('modalCreate')">[ CANCELAR ]</button>
                <button class="btn btn-primary" onclick="saveRecord()">[ GUARDAR_USUARIO ]</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════ MODAL: CREAR / EDITAR SERVIDOR -->
    <div class="modal-overlay" id="modalServer" onclick="closeOnOverlay(event, 'modalServer')">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-terminal-btns">
                    <span class="mtb mtb-red" onclick="closeModal('modalServer')"></span>
                    <span class="mtb mtb-yellow"></span>
                    <span class="mtb mtb-green"></span>
                </div>
                <span class="modal-title" id="modalServerTitle">NUEVO_SERVIDOR.exe</span>
            </div>
            <div class="modal-body">
                <form id="formServer" novalidate>
                    <input type="hidden" id="editServerId">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; NOMBRE_SERVIDOR</label>
                            <input type="text" id="sNombre" class="form-input" placeholder="App Banking" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; AMBIENTE</label>
                            <select id="sAmbiente" class="form-input form-select"></select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; DIRECCIÓN_IP</label>
                            <input type="text" id="sIp" class="form-input" placeholder="10.11.10.160" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; PUERTO_SSH</label>
                            <input type="number" id="sPuerto" class="form-input" value="22" min="1" max="65535" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; USUARIO_SSH</label>
                            <input type="text" id="sUsuarioSsh" class="form-input" placeholder="djimenez" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; MÉTODO_AUTH</label>
                            <select id="sMetodoAuth" class="form-input form-select">
                                <option value="KEY">KEY</option>
                                <option value="PASSWORD">PASSWORD</option>
                                <option value="AGENT">AGENT</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; SISTEMA_OPERATIVO</label>
                            <input type="text" id="sSo" class="form-input" placeholder="Ubuntu 24.04 LTS">
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; ESTADO</label>
                            <select id="sEstado" class="form-input form-select">
                                <option value="ACTIVO">ACTIVO</option>
                                <option value="INACTIVO">INACTIVO</option>
                                <option value="MANTENIMIENTO">MANTENIMIENTO</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">&gt; OBSERVACIONES</label>
                        <input type="text" id="sObs" class="form-input" placeholder="Notas del servidor">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="closeModal('modalServer')">[ CANCELAR ]</button>
                <button class="btn btn-primary" onclick="saveServer()">[ GUARDAR_SERVIDOR ]</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════ MODAL: CREAR / EDITAR BASE DE DATOS -->
    <?php if ($puedeGestionarBases): ?>
    <div class="modal-overlay" id="modalBase" onclick="closeOnOverlay(event, 'modalBase')">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-terminal-btns">
                    <span class="mtb mtb-red" onclick="closeModal('modalBase')"></span>
                    <span class="mtb mtb-yellow"></span>
                    <span class="mtb mtb-green"></span>
                </div>
                <span class="modal-title" id="modalBaseTitle">NUEVA BASE_ DE DATOS</span>
            </div>
            <div class="modal-body">
                <form id="formBase" novalidate autocomplete="off">
                    <input type="hidden" id="editBaseId">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; SISTEMA</label>
                            <input type="text" id="bSistema" class="form-input" list="bSistemasList" placeholder="CORE BANCARIO" required>
                            <datalist id="bSistemasList">
                                <option value="CORE BANCARIO">
                                <option value="CANALES DIGITALES">
                                <option value="WEB OFICIAL">
                            </datalist>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; AMBIENTE</label>
                            <select id="bAmbiente" class="form-input form-select"></select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; NOMBRE_BASE_DE_DATOS</label>
                            <input type="text" id="bNombre" class="form-input" placeholder="core_prod" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; SERVIDOR (opcional)</label>
                            <select id="bServidor" class="form-input form-select"></select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; MOTOR</label>
                            <input type="text" id="bMotor" class="form-input" list="bMotoresList" placeholder="MySQL" required>
                            <datalist id="bMotoresList">
                                <option value="MySQL">
                                <option value="MariaDB">
                                <option value="PostgreSQL">
                                <option value="Oracle">
                                <option value="SQL Server">
                                <option value="MongoDB">
                                <option value="Redis">
                            </datalist>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; VERSIÓN</label>
                            <input type="text" id="bVersion" class="form-input" placeholder="8.0.36">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; DIRECCIÓN_IP</label>
                            <input type="text" id="bIp" class="form-input" placeholder="10.11.10.160" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; PUERTO</label>
                            <input type="number" id="bPuerto" class="form-input" value="3306" min="1" max="65535" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; USUARIO</label>
                            <input type="text" id="bUsuario" class="form-input" placeholder="usuario_bd" autocomplete="off" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; CLAVE</label>
                            <input type="password" id="bClave" class="form-input" autocomplete="new-password" placeholder="">
                            <small id="bClaveHint" class="text-small" style="opacity:.7;">Se guarda cifrada.</small>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">&gt; ESTADO</label>
                            <select id="bEstado" class="form-input form-select">
                                <option value="ACTIVA">ACTIVA</option>
                                <option value="INACTIVA">INACTIVA</option>
                                <option value="MANTENIMIENTO">MANTENIMIENTO</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">&gt; OBSERVACIONES</label>
                            <input type="text" id="bObs" class="form-input" placeholder="Notas de la base de datos">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="closeModal('modalBase')">[ CANCELAR ]</button>
                <button class="btn btn-primary" onclick="saveBase()">[ GUARDAR_BASE_DE_DATOS ]</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════ MODAL: CLAVE DE BASE DE DATOS -->
    <div class="modal-overlay" id="modalClave" onclick="closeOnOverlay(event, 'modalClave')">
        <div class="modal modal-sm">
            <div class="modal-header">
                <div class="modal-terminal-btns">
                    <span class="mtb mtb-red" onclick="closeModal('modalClave')"></span>
                    <span class="mtb mtb-yellow"></span>
                    <span class="mtb mtb-green"></span>
                </div>
                <span class="modal-title">CLAVE_BASE_DE_DATOS.exe</span>
            </div>
            <div class="modal-body">
                <div class="detail-grid">
                    <div class="detail-item"><label>BASE DE DATOS</label><span id="claveBase">-</span></div>
                    <div class="detail-item"><label>IP : PUERTO</label><span id="claveHost">-</span></div>
                    <div class="detail-item"><label>USUARIO</label><span id="claveUsuario">-</span></div>
                    <div class="detail-item">
                        <label>CLAVE</label>
                        <span id="claveValor" class="font-mono" style="word-break: break-all; user-select: all;">••••••••</span>
                    </div>
                </div>
                <small class="text-small" style="opacity:.7;">Esta consulta queda registrada en Auditoría.</small>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="closeModal('modalClave')">[ CERRAR ]</button>
                <button class="btn btn-primary" id="btnCopiarClave" onclick="copyBasePassword()">[ COPIAR ]</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ═══════════════════════════════ MODAL: CONFIRMAR ELIMINAR -->
    <div class="modal-overlay" id="modalDelete" onclick="closeOnOverlay(event, 'modalDelete')">
        <div class="modal modal-sm">
            <div class="modal-header">
                <div class="modal-terminal-btns">
                    <span class="mtb mtb-red" onclick="closeModal('modalDelete')"></span>
                    <span class="mtb mtb-yellow"></span>
                    <span class="mtb mtb-green"></span>
                </div>
                <span class="modal-title">CONFIRMAR_ELIMINACIÓN.exe</span>
            </div>
            <div class="modal-body">
                <div class="delete-warn">
                    <div class="warn-icon">⚠</div>
                    <p class="warn-text">¿Confirma la eliminación de <strong id="deleteTarget"></strong>?</p>
                    <p class="warn-sub">[ ESTA_ACCIÓN_ES_IRREVERSIBLE ]</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="closeModal('modalDelete')">[ CANCELAR ]</button>
                <button class="btn btn-danger" onclick="confirmDelete()">[ ELIMINAR_REGISTRO ]</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════ MODAL: VER DETALLE -->
    <div class="modal-overlay" id="modalView" onclick="closeOnOverlay(event, 'modalView')">
        <div class="modal">
            <div class="modal-header">
                <div class="modal-terminal-btns">
                    <span class="mtb mtb-red" onclick="closeModal('modalView')"></span>
                    <span class="mtb mtb-yellow"></span>
                    <span class="mtb mtb-green"></span>
                </div>
                <span class="modal-title">DETALLE REGISTRO</span>
            </div>
            <div class="modal-body" id="modalViewBody"></div>
            <div class="modal-footer">
                <button class="btn btn-ghost" onclick="closeModal('modalView')">[ CERRAR ]</button>
                <button class="btn btn-outline" id="btnEditFromView" onclick="editFromView()">[ EDITAR ]</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════ MODAL ALERTA -->
    <div class="modal-overlay" id="modalAlert" onclick="if(event.target===this)window.closeAlert()">
        <div class="modal-alert">
            <div class="modal-alert-header">
                <div class="modal-alert-title">[ NOTIFICACIÓN DEL SISTEMA ]</div>
                <span class="mtb mtb-red" onclick="window.closeAlert()"></span>
            </div>
            <div class="modal-alert-body">
                <div class="modal-alert-icon">
                    <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="#00ff41" stroke-width="2">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </div>
                <p class="modal-alert-message" id="alertMessage"></p>
            </div>
            <div class="modal-alert-footer">
                <button class="modal-alert-btn" onclick="window.closeAlert()">[ ENTENDIDO ]</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════ TOAST CONTAINER -->
    <div class="toast-container" id="toastContainer"></div>


<script>
    window.CURRENT_SESSION = <?= json_encode($sessionUser, JSON_UNESCAPED_UNICODE) ?>;
</script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

<script src="js/audit-analytics.js?v=<?= (int) @filemtime(__DIR__ . '/js/audit-analytics.js') ?>"></script>
<script src="js/admin.js?v=<?= (int) @filemtime(__DIR__ . '/js/admin.js') ?>"></script>

<!-- MANEJADORES DE BASES DE DATOS -->
<script src="js/database-engines.js?v=<?= (int) @filemtime(__DIR__ . '/js/database-engines.js') ?>"></script>

<script src="js/api_debug.js"></script>
<script src="js/monitor.js"></script>
<script src="js/monitor_extra.js"></script>
<script src="js/usuarios_stats.js"></script>
<script src="js/servidores_stats.js"></script>
<script src="js/auditoria_stats.js"></script>





</body>

</html>