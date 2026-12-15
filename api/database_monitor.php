
<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * MONITOR REAL MYSQL / MARIADB
 */

require_once __DIR__ . '/helpers.php';

$user = requireAuth();
requireRole($user, ['ROOT']);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, [
        'ok' => false,
        'error' => 'Método no permitido.'
    ]);
}

try {
    // Conexión REAL de COMPASS BANK
    $pdo = getAppDatabase();

    // Base de datos actualmente conectada
    $database = (string) $pdo->query(
        'SELECT DATABASE()'
    )->fetchColumn();

    // Versión del motor
    $version = (string) $pdo->query(
        'SELECT VERSION()'
    )->fetchColumn();

    // Estadísticas globales
    $rows = $pdo->query("
        SHOW GLOBAL STATUS WHERE Variable_name IN (
            'Threads_connected',
            'Threads_running',
            'Max_used_connections',
            'Questions',
            'Queries',
            'Slow_queries',
            'Com_select',
            'Com_insert',
            'Com_update',
            'Com_delete',
            'Com_commit',
            'Com_rollback',
            'Uptime'
        )
    ")->fetchAll();

    $status = [];

    foreach ($rows as $row) {
        $status[$row['Variable_name']] = (int) $row['Value'];
    }

    // Variables globales
    $variables = $pdo->query("
        SHOW GLOBAL VARIABLES WHERE Variable_name = 'max_connections'
    ")->fetchAll();

    $maxConnections = (int) ($variables[0]['Value'] ?? 0);

    // Tamaño de la base actual
    $sizeStmt = $pdo->prepare("
        SELECT
            COUNT(*) AS tablas,
            COALESCE(SUM(data_length), 0) AS datos,
            COALESCE(SUM(index_length), 0) AS indices
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = :database
    ");

    $sizeStmt->execute([
        ':database' => $database
    ]);

    $size = $sizeStmt->fetch();

    // Procesos
    $processes = [];
    $warning = null;

    try {
        $processList = $pdo->query(
            'SHOW FULL PROCESSLIST'
        )->fetchAll();

        foreach ($processList as $process) {
            if (($process['db'] ?? null) !== $database) {
                continue;
            }

            $processes[] = [
                'pid' => (int) $process['Id'],
                'usuario' => $process['User'],
                'estado' => $process['Command'],
                'tiempo' => (int) $process['Time'],
                'detalle' => $process['State'] ?? '',
                'consulta' => mb_substr(
                    (string) ($process['Info'] ?? ''),
                    0,
                    200
                )
            ];

            if (count($processes) >= 30) {
                break;
            }
        }

    } catch (Throwable $e) {
        $warning = 'Permiso PROCESS no disponible. Se muestran únicamente las estadísticas autorizadas.';
        error_log('COMPASS MONITOR PROCESSLIST: ' . $e->getMessage());
    }

    $connected = $status['Threads_connected'] ?? 0;

    $percentage = $maxConnections > 0
        ? round(($connected / $maxConnections) * 100, 2)
        : 0;

    header('Cache-Control: no-store, no-cache, must-revalidate');

    jsonResponse(200, [
        'ok' => true,

        'base' => [
            'nombre' => $database,
            'motor' => 'MySQL / MariaDB',
            'version' => $version
        ],

        'metricas' => [
            'conexiones_activas' => $connected,
            'conexiones_maximas' => $maxConnections,
            'conexiones_pico' => $status['Max_used_connections'] ?? 0,
            'conexiones_porcentaje' => $percentage,

            'consultas_activas' => $status['Threads_running'] ?? 0,
            'consultas_lentas' => $status['Slow_queries'] ?? 0,
            'consultas_totales' => $status['Questions'] ?? 0,

            'consultas_select' => $status['Com_select'] ?? 0,
            'consultas_insert' => $status['Com_insert'] ?? 0,
            'consultas_update' => $status['Com_update'] ?? 0,
            'consultas_delete' => $status['Com_delete'] ?? 0,

            'transacciones_commit' => $status['Com_commit'] ?? 0,
            'transacciones_rollback' => $status['Com_rollback'] ?? 0,

            'uptime' => $status['Uptime'] ?? 0,

            'tablas' => (int) $size['tablas'],
            'datos_bytes' => (int) $size['datos'],
            'indices_bytes' => (int) $size['indices'],
            'total_bytes' => (int) $size['datos'] + (int) $size['indices']
        ],

        'procesos' => $processes,
        'advertencia_procesos' => $warning,

        'actualizado' => date('Y-m-d H:i:s'),

        'alcance' => 'Conexión principal COMPASS BANK · Estadísticas globales del motor y tamaño de compass_bank.'
    ]);

} catch (Throwable $e) {

    error_log('COMPASS DATABASE MONITOR: ' . $e->getMessage());

    jsonResponse(503, [
        'ok' => false,
        'error' => 'No se pudo consultar la conexión principal MySQL/MariaDB.'
    ]);
}
