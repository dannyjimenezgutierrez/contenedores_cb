
<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * API REST - CATÁLOGO DE PERMISOS
 *
 * GET - Consultar permisos.
 *
 * Acceso exclusivo para Root.
 */

require_once __DIR__ . '/helpers.php';

$currentUser = requireAuth();
requireRole($currentUser, ['ROOT']);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method !== 'GET') {
    header('Allow: GET');

    jsonResponse(405, [
        'ok' => false,
        'error' => 'Este endpoint solamente permite consultas GET.',
    ]);
}

try {
    $pdo = getDbConnection();

    $modulo = trim((string) ($_GET['modulo'] ?? ''));
    $mostrarInactivos = isset($_GET['inactivos'])
        && $_GET['inactivos'] === '1';

    $sql = "
        SELECT
            id_permiso,
            codigo,
            modulo,
            accion,
            descripcion,
            estado,
            fecha_creacion
        FROM permisos
    ";

    $conditions = [];
    $params = [];

    if (!$mostrarInactivos) {
        $conditions[] = 'estado = 1';
    }

    if ($modulo !== '') {
        $conditions[] = 'modulo = :modulo';
        $params[':modulo'] = $modulo;
    }

    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= "
        ORDER BY
            modulo ASC,
            id_permiso ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $modulos = [];

    foreach ($permisos as $permiso) {
        $nombreModulo = (string) $permiso['modulo'];

        if (!isset($modulos[$nombreModulo])) {
            $modulos[$nombreModulo] = [
                'modulo' => $nombreModulo,
                'permisos' => [],
            ];
        }

        $modulos[$nombreModulo]['permisos'][] = $permiso;
    }

    jsonResponse(200, [
        'ok' => true,
        'total' => count($permisos),
        'permisos' => $permisos,
        'modulos' => array_values($modulos),
    ]);

} catch (PDOException $e) {
    error_log('COMPASS - Error PDO en permisos.php: ' . $e->getMessage());

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error al consultar el catálogo de permisos.',
    ]);

} catch (Throwable $e) {
    error_log('COMPASS - Error en permisos.php: ' . $e->getMessage());

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error interno al consultar los permisos.',
    ]);
}
