<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * API REST - GESTIÓN DE USUARIOS
 *
 * Métodos:
 * GET    - Consultar usuarios
 * POST   - Registrar usuario
 * PUT    - Actualizar usuario
 * DELETE - Eliminar usuario
 */

require_once __DIR__ . '/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$currentUser = requireAuth();
requireRole($currentUser, ['ADMINISTRADOR']);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$data = getJsonBody();

$userId = (int) ($currentUser['id_usuario'] ?? 0);

try {
    $pdo = getDbConnection();

    /*
    |--------------------------------------------------------------------------
    | GET - CONSULTAR USUARIOS
    |--------------------------------------------------------------------------
    */

    if ($method === 'GET') {
        $stmt = $pdo->query("
            SELECT
                u.id_usuario AS id,
                u.id_usuario,
                u.nombre,
                u.apellido,
                u.usuario,
                u.correo,
                u.estado,
                u.ultimo_acceso,
                u.fecha_creacion,
                GROUP_CONCAT(
                    DISTINCT r.nombre
                    ORDER BY r.nombre
                    SEPARATOR ', '
                ) AS rol,
                MIN(ur.id_rol) AS id_rol
            FROM usuarios u
            LEFT JOIN usuario_roles ur
                ON ur.id_usuario = u.id_usuario
            LEFT JOIN roles r
                ON r.id_rol = ur.id_rol
            GROUP BY u.id_usuario
            ORDER BY u.id_usuario ASC
        ");

        jsonResponse(200, [
            'ok' => true,
            'usuarios' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | POST - REGISTRAR USUARIO
    |--------------------------------------------------------------------------
    */

    if ($method === 'POST') {
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $apellido = trim((string) ($data['apellido'] ?? ''));
        $usuario = trim((string) ($data['usuario'] ?? ''));
        $correo = trim((string) ($data['correo'] ?? ''));
        $clave = (string) ($data['clave'] ?? '');
        $idRol = (int) ($data['id_rol'] ?? 0);
        $estado = strtoupper(trim((string) ($data['estado'] ?? 'ACTIVO')));

        if (
            $nombre === '' ||
            $apellido === '' ||
            $usuario === '' ||
            $correo === '' ||
            $clave === '' ||
            $idRol <= 0
        ) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'Todos los campos obligatorios deben completarse.'
            ]);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El correo electrónico no tiene un formato válido.'
            ]);
        }

        if (strlen($clave) < 6) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'La contraseña debe tener al menos 6 caracteres.'
            ]);
        }

        if (!in_array($estado, ['ACTIVO', 'INACTIVO', 'BLOQUEADO'], true)) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El estado del usuario no es válido.'
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_rol
            FROM roles
            WHERE id_rol = :id_rol
              AND estado = 1
            LIMIT 1
        ");

        $stmt->execute([':id_rol' => $idRol]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El rol seleccionado no existe o está inactivo.'
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_usuario
            FROM usuarios
            WHERE usuario = :usuario
               OR correo = :correo
            LIMIT 1
        ");

        $stmt->execute([
            ':usuario' => $usuario,
            ':correo' => $correo
        ]);

        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            jsonResponse(409, [
                'ok' => false,
                'error' => 'El nombre de usuario o correo electrónico ya está registrado.'
            ]);
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO usuarios (
                nombre,
                apellido,
                usuario,
                correo,
                clave_hash,
                estado
            ) VALUES (
                :nombre,
                :apellido,
                :usuario,
                :correo,
                :clave_hash,
                :estado
            )
        ");

        $stmt->execute([
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':usuario' => $usuario,
            ':correo' => $correo,
            ':clave_hash' => password_hash($clave, PASSWORD_DEFAULT),
            ':estado' => $estado
        ]);

        $nuevoId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO usuario_roles (
                id_usuario,
                id_rol
            ) VALUES (
                :id_usuario,
                :id_rol
            )
        ");

        $stmt->execute([
            ':id_usuario' => $nuevoId,
            ':id_rol' => $idRol
        ]);

        registrarOperacion(
            $pdo,
            $userId,
            'CREAR_USUARIO',
            "Usuario creado: {$usuario} (ID {$nuevoId})",
            'EXITOSO'
        );

        $pdo->commit();

        jsonResponse(201, [
            'ok' => true,
            'mensaje' => 'Usuario registrado correctamente.',
            'id' => $nuevoId
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PUT - ACTUALIZAR USUARIO
    |--------------------------------------------------------------------------
    */

    if ($method === 'PUT') {
        $id = (int) ($data['id'] ?? 0);

        $nombre = trim((string) ($data['nombre'] ?? ''));
        $apellido = trim((string) ($data['apellido'] ?? ''));
        $usuario = trim((string) ($data['usuario'] ?? ''));
        $correo = trim((string) ($data['correo'] ?? ''));
        $clave = (string) ($data['clave'] ?? '');
        $idRol = (int) ($data['id_rol'] ?? 0);
        $estado = strtoupper(trim((string) ($data['estado'] ?? 'ACTIVO')));

        if (
            $id <= 0 ||
            $nombre === '' ||
            $apellido === '' ||
            $usuario === '' ||
            $correo === '' ||
            $idRol <= 0
        ) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'Los datos del usuario están incompletos.'
            ]);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El correo electrónico no tiene un formato válido.'
            ]);
        }

        if ($clave !== '' && strlen($clave) < 6) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'La contraseña debe tener al menos 6 caracteres.'
            ]);
        }

        if (!in_array($estado, ['ACTIVO', 'INACTIVO', 'BLOQUEADO'], true)) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El estado del usuario no es válido.'
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_usuario
            FROM usuarios
            WHERE id_usuario = :id
            LIMIT 1
        ");

        $stmt->execute([':id' => $id]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            jsonResponse(404, [
                'ok' => false,
                'error' => 'El usuario que intenta actualizar no existe.'
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_usuario
            FROM usuarios
            WHERE (usuario = :usuario OR correo = :correo)
              AND id_usuario <> :id
            LIMIT 1
        ");

        $stmt->execute([
            ':usuario' => $usuario,
            ':correo' => $correo,
            ':id' => $id
        ]);

        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            jsonResponse(409, [
                'ok' => false,
                'error' => 'El nombre de usuario o correo ya pertenece a otro usuario.'
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT id_rol
            FROM roles
            WHERE id_rol = :id_rol
              AND estado = 1
            LIMIT 1
        ");

        $stmt->execute([':id_rol' => $idRol]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El rol seleccionado no existe o está inactivo.'
            ]);
        }

        $pdo->beginTransaction();

        if ($clave !== '') {
            $stmt = $pdo->prepare("
                UPDATE usuarios
                SET
                    nombre = :nombre,
                    apellido = :apellido,
                    usuario = :usuario,
                    correo = :correo,
                    clave_hash = :clave_hash,
                    estado = :estado
                WHERE id_usuario = :id
            ");

            $stmt->execute([
                ':nombre' => $nombre,
                ':apellido' => $apellido,
                ':usuario' => $usuario,
                ':correo' => $correo,
                ':clave_hash' => password_hash($clave, PASSWORD_DEFAULT),
                ':estado' => $estado,
                ':id' => $id
            ]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE usuarios
                SET
                    nombre = :nombre,
                    apellido = :apellido,
                    usuario = :usuario,
                    correo = :correo,
                    estado = :estado
                WHERE id_usuario = :id
            ");

            $stmt->execute([
                ':nombre' => $nombre,
                ':apellido' => $apellido,
                ':usuario' => $usuario,
                ':correo' => $correo,
                ':estado' => $estado,
                ':id' => $id
            ]);
        }

        $stmt = $pdo->prepare("
            DELETE FROM usuario_roles
            WHERE id_usuario = :id
        ");

        $stmt->execute([':id' => $id]);

        $stmt = $pdo->prepare("
            INSERT INTO usuario_roles (
                id_usuario,
                id_rol
            ) VALUES (
                :id_usuario,
                :id_rol
            )
        ");

        $stmt->execute([
            ':id_usuario' => $id,
            ':id_rol' => $idRol
        ]);

        registrarOperacion(
            $pdo,
            $userId,
            'ACTUALIZAR_USUARIO',
            "Usuario actualizado: {$usuario} (ID {$id})",
            'EXITOSO'
        );

        $pdo->commit();

        jsonResponse(200, [
            'ok' => true,
            'mensaje' => 'Usuario actualizado correctamente.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE - ELIMINAR USUARIO
    |--------------------------------------------------------------------------
    */

    if ($method === 'DELETE') {
        $id = (int) ($data['id'] ?? 0);

        if ($id <= 0) {
            jsonResponse(422, [
                'ok' => false,
                'error' => 'El identificador del usuario no es válido.'
            ]);
        }

        if ($id === $userId) {
            jsonResponse(403, [
                'ok' => false,
                'error' => 'No puede eliminar el usuario con el que inició sesión.'
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT usuario
            FROM usuarios
            WHERE id_usuario = :id
            LIMIT 1
        ");

        $stmt->execute([':id' => $id]);

        $usuarioEliminar = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuarioEliminar) {
            jsonResponse(404, [
                'ok' => false,
                'error' => 'El usuario que intenta eliminar no existe.'
            ]);
        }

        $pdo->beginTransaction();

        // Conservar el historial de operaciones del usuario.
        $stmt = $pdo->prepare("
            UPDATE historial_operaciones
            SET id_usuario = NULL
            WHERE id_usuario = :id
        ");

        $stmt->execute([':id' => $id]);

        // Eliminar primero la relación con sus roles.
        $stmt = $pdo->prepare("
            DELETE FROM usuario_roles
            WHERE id_usuario = :id
        ");

        $stmt->execute([':id' => $id]);

        // Eliminar el usuario.
        $stmt = $pdo->prepare("
            DELETE FROM usuarios
            WHERE id_usuario = :id
        ");

        $stmt->execute([':id' => $id]);

        registrarOperacion(
            $pdo,
            $userId,
            'ELIMINAR_USUARIO',
            "Usuario eliminado: {$usuarioEliminar['usuario']} (ID {$id})",
            'EXITOSO'
        );

        $pdo->commit();

        jsonResponse(200, [
            'ok' => true,
            'mensaje' => 'Usuario eliminado correctamente.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MÉTODO NO PERMITIDO
    |--------------------------------------------------------------------------
    */

    header('Allow: GET, POST, PUT, DELETE');

    jsonResponse(405, [
        'ok' => false,
        'error' => 'Método HTTP no permitido.'
    ]);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('COMPASS - Error PDO en usuarios.php: ' . $e->getMessage());

    if ($e->getCode() === '23000') {
        jsonResponse(409, [
            'ok' => false,
            'error' => 'No se pudo completar la operación por un registro duplicado o una relación existente.'
        ]);
    }

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error de base de datos al procesar la operación de usuarios.'
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('COMPASS - Error en usuarios.php: ' . $e->getMessage());

    jsonResponse(500, [
        'ok' => false,
        'error' => 'Error interno al procesar la operación de usuarios.'
    ]);
}