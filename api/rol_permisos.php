
<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * API REST - ASIGNACIÓN DE PERMISOS A PERFILES
 *
 * GET - Consultar permisos de un perfil.
 * PUT - Reemplazar permisos asignados a un perfil.
 *
 * Acceso exclusivo para Root.
 *
 * GET:
 * /api/rol_permisos.php?id_rol=2
 *
 * PUT:
 * {
 *   "id_rol": 2,
 *   "permisos": [1, 2, 3, 7]
 * }
 */

require_once __DIR__ . '/helpers.php';

$currentUser = requireAuth();
requireRole($currentUser, ['ROOT']);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$data = getJsonBody();

$userId = (int) $currentUser['id_usuario'];

try {
    $pdo = getDbConnection();

    /*
    |--------------------------------------------------------------------------
    | OBTENER PERFIL
    |--------------------------------------------------------------------------
    */
    $idRol = (int) (
        $data['id_rol']
        ?? $_GET['id_rol']
        ?? 0
    );

    if ($idRol <= 0) {
        jsonResponse(422, [
            'ok' => false,
            'error' => 'Debe indicar un identificador de perfil válido.',
        ]);
    }

    $stmt = $pdo->prepare("
        SELECT id_rol, nombre, descripcion, estado
        FROM roles
        WHERE id_rol = :id_rol
        LIMIT 1
    ");

    $stmt->execute([':id_rol' => $idRol]);
    $rol = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$rol) {
        jsonResponse(404, [
            'ok' => false,
            'error' => 'El perfil solicitado no existe.',
        ]);
    }

    $esRoot = strtoupper((string) $rol['nombre']) === 'ROOT';

    /*
    |--------------------------------------------------------------------------
    | GET - CONSULTAR PERMISOS DEL PERFIL
    |--------------------------------------------------------------------------
    */
    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT
                p.id_permiso,
                p.codigo,
                p.modulo,
                p.accion,
                p.descripcion,
                p.estado,
                CASE
                    WHEN :es_root = 1 THEN 1
                    WHEN rp.id_permiso IS NOT NULL THEN 1
                    ELSE 0
                END AS asignado
            FROM permisos p
            LEFT JOIN rol_permisos rp
                ON rp.id_permiso = p.id_permiso
               AND rp.id_rol = :id_rol
            WHERE p.estado = 1
            ORDER BY p.modulo ASC, p.id_permiso ASC
        ");

        $stmt->execute([
            ':es_root' => $esRoot ? 1 : 0,
            ':id_rol' => $idRol,
        ]);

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
            'rol' => $rol,
            'es_root' => $esRoot,
            'total' => count($permisos),
            'permisos' => $permisos,
            'modulos' => array_values($modulos),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PUT - ASIGNAR PERMISOS AL PERFIL
    |--------------------------------------------------------------------------
    */
    if ($method === 'PUT') {
        if ($esRoot) {
            jsonResponse(403, [
                'ok' => false,
                'error' => 'Root tiene acceso total automático y no requiere asignación de permisos.',
            ]);
        }

        if ((int) $rol['estado'] !== 1) {
            jsonResponse(409, [
                'ok' => false,
                'error' => 'No se pueden modificar los permisos de un perfil inactivo.',
            ]);
        }

        if (!array_key_exists('permisos', $data) || !is_array($data['permisos'])) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'Debe enviar un arreglo de identificadores de permisos.',
            ]);
        }

        $idsPermisos = [];

        foreach ($data['permisos'] as $idPermiso) {
            if (
                !is_int($idPermiso) &&
                !(is_string($idPermiso) && ctype_digit($idPermiso))
            ) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'La lista contiene un identificador de permiso no válido.',
                ]);
            }

            $id = (int) $idPermiso;

            if ($id <= 0) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'La lista contiene un identificador de permiso no válido.',
                ]);
            }

            $idsPermisos[] = $id;
        }

        $idsPermisos = array_values(array_unique($idsPermisos));

        /*
         * Comprobar que todos los permisos existen y están activos.
         */
        if ($idsPermisos !== []) {
            $placeholders = implode(
                ', ',
                array_fill(0, count($idsPermisos), '?')
            );

            $stmt = $pdo->prepare("
                SELECT id_permiso
                FROM permisos
                WHERE estado = 1
                  AND id_permiso IN ({$placeholders})
            ");

            $stmt->execute($idsPermisos);

            $idsValidos = array_map(
                'intval',
                $stmt->fetchAll(PDO::FETCH_COLUMN)
            );

            sort($idsValidos);
            $idsSolicitados = $idsPermisos;
            sort($idsSolicitados);

            if ($idsValidos !== $idsSolicitados) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'Uno o varios permisos no existen o están inactivos.',
                ]);
            }
        }

        /*
         * Reemplazar las asignaciones en una transacción.
         */
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            DELETE FROM rol_permisos
            WHERE id_rol = :id_rol
        ");

        $stmt->execute([':id_rol' => $idRol]);

        if ($idsPermisos !== []) {
            $stmt = $pdo->prepare("
                INSERT INTO rol_permisos
                    (id_rol, id_permiso)
                VALUES
                    (:id_rol, :id_permiso)
            ");

            foreach ($idsPermisos as $idPermiso) {
                $stmt->execute([
                    ':id_rol' => $idRol,
                    ':id_permiso' => $idPermiso,
                ]);
            }
        }

        registrarOperacion(
            $pdo,
            $userId,
            'ASIGNAR_PERMISOS',
            'Permisos actualizados para el perfil ' .
            $rol['nombre'] .
            ' (ID ' . $idRol . '). Total asignados: ' .
            count($idsPermisos),
            'EXITOSO'
        );

        $pdo->commit();

        jsonResponse(200, [
            'ok' => true,
            'mensaje' => 'Permisos asignados correctamente.',
            'id_rol' => $idRol,
            'total_asignados' => count($idsPermisos),
        ]);
    }

    header('Allow: GET, PUT');

    jsonResponse(405, [
        'ok' => false,
        'error' => 'Método HTTP no permitido.',
    ]);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('COMPASS - Error PDO en rol_permisos.php: ' . $e->getMessage());

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error de base de datos al administrar los permisos del perfil.',
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('COMPASS - Error en rol_permisos.php: ' . $e->getMessage());

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error interno al administrar los permisos del perfil.',
    ]);
}
