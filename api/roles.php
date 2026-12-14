
<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * API REST - ADMINISTRACIÓN DE PERFILES
 *
 * GET    Consultar perfiles.
 * POST   Crear perfil.
 * PUT    Editar perfil.
 * DELETE Desactivar perfil.
 *
 * Acceso exclusivo para Root.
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
    | GET - CONSULTAR PERFILES
    |--------------------------------------------------------------------------
    */
    if ($method === 'GET') {
        $stmt = $pdo->query("
            SELECT
                r.id_rol,
                r.nombre,
                r.descripcion,
                r.estado,
                COUNT(DISTINCT ur.id_usuario) AS total_usuarios,
                COUNT(DISTINCT rp.id_permiso) AS total_permisos
            FROM roles r
            LEFT JOIN usuario_roles ur
                ON ur.id_rol = r.id_rol
            LEFT JOIN rol_permisos rp
                ON rp.id_rol = r.id_rol
            GROUP BY
                r.id_rol,
                r.nombre,
                r.descripcion,
                r.estado
            ORDER BY
                CASE
                    WHEN UPPER(r.nombre) = 'ROOT' THEN 0
                    ELSE 1
                END,
                r.id_rol ASC
        ");

        jsonResponse(200, [
            'ok' => true,
            'roles' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | POST - CREAR PERFIL
    |--------------------------------------------------------------------------
    */
    if ($method === 'POST') {
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $descripcion = trim((string) ($data['descripcion'] ?? ''));

        if ($nombre === '') {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El nombre del perfil es obligatorio.',
            ]);
        }

        if (mb_strlen($nombre, 'UTF-8') > 50) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El nombre del perfil no puede superar 50 caracteres.',
            ]);
        }

        if (mb_strlen($descripcion, 'UTF-8') > 255) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'La descripción no puede superar 255 caracteres.',
            ]);
        }

        if (strtoupper($nombre) === 'ROOT') {
            jsonResponse(403, [
                'ok' => false,
                'error' => 'El nombre ROOT está reservado para el perfil principal.',
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_rol
            FROM roles
            WHERE UPPER(nombre) = UPPER(:nombre)
            LIMIT 1
        ");

        $stmt->execute([':nombre' => $nombre]);

        if ($stmt->fetch()) {
            jsonResponse(409, [
                'ok' => false,
                'error' => 'Ya existe un perfil con ese nombre.',
            ]);
        }

        $stmt = $pdo->prepare("
            INSERT INTO roles (nombre, descripcion, estado)
            VALUES (:nombre, :descripcion, 1)
        ");

        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion !== '' ? $descripcion : null,
        ]);

        $nuevoId = (int) $pdo->lastInsertId();

        registrarOperacion(
            $pdo,
            $userId,
            'CREAR_PERFIL',
            "Perfil creado: {$nombre} (ID {$nuevoId})",
            'EXITOSO'
        );

        jsonResponse(201, [
            'ok' => true,
            'mensaje' => 'Perfil creado correctamente.',
            'id_rol' => $nuevoId,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PUT - ACTUALIZAR PERFIL
    |--------------------------------------------------------------------------
    */
    if ($method === 'PUT') {
        $idRol = (int) ($data['id_rol'] ?? 0);
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $descripcion = trim((string) ($data['descripcion'] ?? ''));

        if ($idRol <= 0 || $nombre === '') {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'Debe indicar un perfil válido y su nombre.',
            ]);
        }

        if (
            mb_strlen($nombre, 'UTF-8') > 50 ||
            mb_strlen($descripcion, 'UTF-8') > 255
        ) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El nombre o la descripción superan la longitud permitida.',
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_rol, nombre, estado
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

        if (strtoupper((string) $rol['nombre']) === 'ROOT') {
            jsonResponse(403, [
                'ok' => false,
                'error' => 'El perfil ROOT está protegido y no puede modificarse.',
            ]);
        }

        if (strtoupper($nombre) === 'ROOT') {
            jsonResponse(403, [
                'ok' => false,
                'error' => 'No se puede utilizar el nombre ROOT.',
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_rol
            FROM roles
            WHERE UPPER(nombre) = UPPER(:nombre)
              AND id_rol <> :id_rol
            LIMIT 1
        ");

        $stmt->execute([
            ':nombre' => $nombre,
            ':id_rol' => $idRol,
        ]);

        if ($stmt->fetch()) {
            jsonResponse(409, [
                'ok' => false,
                'error' => 'Ya existe otro perfil con ese nombre.',
            ]);
        }

        $stmt = $pdo->prepare("
            UPDATE roles
            SET
                nombre = :nombre,
                descripcion = :descripcion
            WHERE id_rol = :id_rol
        ");

        $stmt->execute([
            ':nombre' => $nombre,
            ':descripcion' => $descripcion !== '' ? $descripcion : null,
            ':id_rol' => $idRol,
        ]);

        registrarOperacion(
            $pdo,
            $userId,
            'ACTUALIZAR_PERFIL',
            "Perfil actualizado: {$nombre} (ID {$idRol})",
            'EXITOSO'
        );

        jsonResponse(200, [
            'ok' => true,
            'mensaje' => 'Perfil actualizado correctamente.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE - DESACTIVAR PERFIL
    |--------------------------------------------------------------------------
    */
    if ($method === 'DELETE') {
        $idRol = (int) ($data['id_rol'] ?? 0);

        if ($idRol <= 0) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El identificador del perfil no es válido.',
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_rol, nombre, estado
            FROM roles
            WHERE id_rol = :id_rol
            LIMIT 1
        ");

        $stmt->execute([':id_rol' => $idRol]);
        $rol = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rol) {
            jsonResponse(404, [
                'ok' => false,
                'error' => 'El perfil que intenta desactivar no existe.',
            ]);
        }

        if (strtoupper((string) $rol['nombre']) === 'ROOT') {
            jsonResponse(403, [
                'ok' => false,
                'error' => 'El perfil ROOT no puede desactivarse.',
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM usuario_roles
            WHERE id_rol = :id_rol
        ");

        $stmt->execute([':id_rol' => $idRol]);
        $totalUsuarios = (int) $stmt->fetchColumn();

        if ($totalUsuarios > 0) {
            jsonResponse(409, [
                'ok' => false,
                'error' => 'No se puede desactivar el perfil porque tiene usuarios asociados.',
                'total_usuarios' => $totalUsuarios,
            ]);
        }

        $stmt = $pdo->prepare("
            UPDATE roles
            SET estado = 0
            WHERE id_rol = :id_rol
        ");

        $stmt->execute([':id_rol' => $idRol]);

        registrarOperacion(
            $pdo,
            $userId,
            'DESACTIVAR_PERFIL',
            "Perfil desactivado: {$rol['nombre']} (ID {$idRol})",
            'EXITOSO'
        );

        jsonResponse(200, [
            'ok' => true,
            'mensaje' => 'Perfil desactivado correctamente.',
        ]);
    }

    header('Allow: GET, POST, PUT, DELETE');

    jsonResponse(405, [
        'ok' => false,
        'error' => 'Método HTTP no permitido.',
    ]);

} catch (PDOException $e) {
    error_log('COMPASS - Error PDO en roles.php: ' . $e->getMessage());

    if ($e->getCode() === '23000') {
        jsonResponse(409, [
            'ok' => false,
            'error' => 'La operación no puede completarse por una relación o registro duplicado.',
        ]);
    }

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error de base de datos al administrar perfiles.',
    ]);

} catch (Throwable $e) {
    error_log('COMPASS - Error en roles.php: ' . $e->getMessage());

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error interno al administrar perfiles.',
    ]);
}
