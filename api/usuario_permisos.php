<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * API REST - PERMISOS INDIVIDUALES DE USUARIOS
 *
 * Acceso exclusivo para Root.
 *
 * GET:
 * /api/usuario_permisos.php?id_usuario=2
 *
 * PUT:
 * {
 *   "id_usuario": 2,
 *   "permisos": [
 *     {"id_permiso": 2, "permitido": 1},
 *     {"id_permiso": 3, "permitido": 0}
 *   ]
 * }
 *
 * permitido:
 * 1 = autorización individual
 * 0 = denegación individual
 *
 * Los permisos no registrados heredan los del perfil.
 */

require_once __DIR__ . '/helpers.php';

$currentUser = requireAuth();
requireRole($currentUser, ['ROOT']);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$data = getJsonBody();

try {
    $pdo = getAppDatabase();

    $idUsuario = (int) (
        $data['id_usuario']
        ?? $_GET['id_usuario']
        ?? 0
    );

    if ($idUsuario <= 0) {
        jsonResponse(422, [
            'ok' => false,
            'error' => 'Debe indicar un identificador de usuario válido.',
        ]);
    }

    $stmt = $pdo->prepare("
        SELECT
            u.id_usuario,
            u.nombre,
            u.apellido,
            u.usuario,
            u.correo,
            u.estado,
            EXISTS (
                SELECT 1
                FROM usuario_roles ur
                INNER JOIN roles r
                    ON r.id_rol = ur.id_rol
                WHERE ur.id_usuario = u.id_usuario
                  AND UPPER(r.nombre) = 'ROOT'
            ) AS es_root
        FROM usuarios u
        WHERE u.id_usuario = :id_usuario
        LIMIT 1
    ");

    $stmt->execute([':id_usuario' => $idUsuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        jsonResponse(404, [
            'ok' => false,
            'error' => 'El usuario solicitado no existe.',
        ]);
    }

    if ((int) $usuario['es_root'] === 1) {
        jsonResponse(403, [
            'ok' => false,
            'error' => 'No se pueden modificar permisos individuales de un usuario Root.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | GET - CONSULTAR PERMISOS INDIVIDUALES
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
                rp.id_permiso AS permiso_perfil,
                up.permitido AS permiso_individual,
                CASE
                    WHEN up.id_permiso IS NOT NULL THEN 'INDIVIDUAL'
                    WHEN rp.id_permiso IS NOT NULL THEN 'HEREDADO'
                    ELSE 'SIN ASIGNAR'
                END AS origen,
                CASE
                    WHEN up.id_permiso IS NOT NULL THEN up.permitido
                    WHEN rp.id_permiso IS NOT NULL THEN 1
                    ELSE 0
                END AS efectivo
            FROM permisos p
            LEFT JOIN usuario_permisos up
                ON up.id_permiso = p.id_permiso
               AND up.id_usuario = :id_usuario
            LEFT JOIN usuario_roles ur
                ON ur.id_usuario = :id_usuario
            LEFT JOIN roles r
                ON r.id_rol = ur.id_rol
               AND r.estado = 1
            LEFT JOIN rol_permisos rp
                ON rp.id_rol = r.id_rol
               AND rp.id_permiso = p.id_permiso
            WHERE p.estado = 1
            GROUP BY
                p.id_permiso,
                p.codigo,
                p.modulo,
                p.accion,
                p.descripcion,
                up.id_permiso,
                up.permitido,
                rp.id_permiso
            ORDER BY p.modulo, p.id_permiso
        ");

        $stmt->execute([':id_usuario' => $idUsuario]);
        $permisos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(200, [
            'ok' => true,
            'usuario' => $usuario,
            'total' => count($permisos),
            'permisos' => $permisos,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PUT - REEMPLAZAR PERMISOS INDIVIDUALES
    |--------------------------------------------------------------------------
    */
    if ($method === 'PUT') {
        if (
            !array_key_exists('permisos', $data) ||
            !is_array($data['permisos'])
        ) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'Debe enviar un arreglo de permisos.',
            ]);
        }

        $asignaciones = [];

        foreach ($data['permisos'] as $item) {
            if (!is_array($item)) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'Formato de permiso individual no válido.',
                ]);
            }

            $idPermiso = $item['id_permiso'] ?? null;
            $permitido = $item['permitido'] ?? null;

            if (
                !(is_int($idPermiso) ||
                  (is_string($idPermiso) && ctype_digit($idPermiso))) ||
                (int) $idPermiso <= 0
            ) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'Identificador de permiso no válido.',
                ]);
            }

            if (
                !in_array($permitido, [0, 1, '0', '1'], true)
            ) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'El valor permitido debe ser 0 o 1.',
                ]);
            }

            $idPermiso = (int) $idPermiso;

            if (isset($asignaciones[$idPermiso])) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'No se permiten permisos duplicados.',
                ]);
            }

            $asignaciones[$idPermiso] = (int) $permitido;
        }

        $ids = array_keys($asignaciones);

        if ($ids !== []) {
            $placeholders = implode(
                ', ',
                array_fill(0, count($ids), '?')
            );

            $stmt = $pdo->prepare("
                SELECT id_permiso
                FROM permisos
                WHERE estado = 1
                  AND id_permiso IN ($placeholders)
            ");

            $stmt->execute($ids);

            $validos = array_map(
                'intval',
                $stmt->fetchAll(PDO::FETCH_COLUMN)
            );

            sort($validos);
            $solicitados = $ids;
            sort($solicitados);

            if ($validos !== $solicitados) {
                jsonResponse(422, [
                    'ok' => false,
                    'error' => 'Uno o varios permisos no existen o están inactivos.',
                ]);
            }
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            DELETE FROM usuario_permisos
            WHERE id_usuario = :id_usuario
        ");

        $stmt->execute([':id_usuario' => $idUsuario]);

        if ($asignaciones !== []) {
            $stmt = $pdo->prepare("
                INSERT INTO usuario_permisos
                    (id_usuario, id_permiso, permitido)
                VALUES
                    (:id_usuario, :id_permiso, :permitido)
            ");

            foreach ($asignaciones as $idPermiso => $permitido) {
                $stmt->execute([
                    ':id_usuario' => $idUsuario,
                    ':id_permiso' => $idPermiso,
                    ':permitido' => $permitido,
                ]);
            }
        }

        registrarOperacion(
            $pdo,
            (int) $currentUser['id_usuario'],
            'PERMISOS_USUARIO',
            'Permisos individuales actualizados para ' .
            $usuario['usuario'] .
            ' (ID ' . $idUsuario . '). Total: ' .
            count($asignaciones),
            'EXITOSO'
        );

        $pdo->commit();

        jsonResponse(200, [
            'ok' => true,
            'mensaje' => 'Permisos individuales actualizados correctamente.',
            'id_usuario' => $idUsuario,
            'total_asignaciones' => count($asignaciones),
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

    error_log(
        'COMPASS - Error PDO en usuario_permisos.php: ' .
        $e->getMessage()
    );

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error de base de datos al administrar permisos individuales.',
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'COMPASS - Error en usuario_permisos.php: ' .
        $e->getMessage()
    );

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error interno al administrar permisos individuales.',
    ]);
}

