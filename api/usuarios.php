<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$currentUser = requireAuth();
requireRole($currentUser, ['ADMINISTRADOR']);

$method = $_SERVER['REQUEST_METHOD'];
$data = getJsonBody();
$adminId = (int) $currentUser['id_usuario'];

try {
    $pdo = getDbConnection();

    if ($method === 'POST') {
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $apellido = trim((string) ($data['apellido'] ?? ''));
        $usuario = trim((string) ($data['usuario'] ?? ''));
        $correo = trim((string) ($data['correo'] ?? ''));
        $idRol = (int) ($data['id_rol'] ?? 0);
        $estado = strtoupper(trim((string) ($data['estado'] ?? 'ACTIVO')));
        $clave = (string) ($data['clave'] ?? '');

        if ($nombre === '' || $apellido === '' || $usuario === '' || $correo === '' || $idRol <= 0 || $clave === '') {
            jsonResponse(400, ['ok' => false, 'error' => 'Complete todos los campos obligatorios del usuario.']);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(400, ['ok' => false, 'error' => 'El correo electrónico no es válido.']);
        }
        if (!in_array($estado, ['ACTIVO', 'INACTIVO', 'BLOQUEADO'], true)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Estado de usuario inválido.']);
        }
        if (strlen($clave) < 6) {
            jsonResponse(400, ['ok' => false, 'error' => 'La contraseña debe tener al menos 6 caracteres.']);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nombre, apellido, usuario, correo, clave_hash, estado)
             VALUES (:nombre, :apellido, :usuario, :correo, :clave_hash, :estado)'
        );
        $stmt->execute([
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':usuario' => $usuario,
            ':correo' => $correo,
            ':clave_hash' => password_hash($clave, PASSWORD_BCRYPT),
            ':estado' => $estado,
        ]);
        $newId = (int) $pdo->lastInsertId();

        $roleStmt = $pdo->prepare('INSERT INTO usuario_roles (id_usuario, id_rol) VALUES (:id_usuario, :id_rol)');
        $roleStmt->execute([':id_usuario' => $newId, ':id_rol' => $idRol]);
        $pdo->commit();

        registrarOperacion($pdo, $adminId, 'CREAR_USUARIO', "Usuario creado: {$usuario} (ID {$newId})", 'EXITOSO');
        jsonResponse(201, ['ok' => true, 'mensaje' => "Usuario {$usuario} creado correctamente.", 'id' => $newId]);
    }

    if ($method === 'PUT') {
        $id = (int) ($data['id'] ?? 0);
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $apellido = trim((string) ($data['apellido'] ?? ''));
        $usuario = trim((string) ($data['usuario'] ?? ''));
        $correo = trim((string) ($data['correo'] ?? ''));
        $idRol = (int) ($data['id_rol'] ?? 0);
        $estado = strtoupper(trim((string) ($data['estado'] ?? 'ACTIVO')));
        $clave = (string) ($data['clave'] ?? '');

        if ($id <= 0 || $nombre === '' || $apellido === '' || $usuario === '' || $correo === '' || $idRol <= 0) {
            jsonResponse(400, ['ok' => false, 'error' => 'Complete todos los campos requeridos para actualizar.']);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(400, ['ok' => false, 'error' => 'El correo electrónico no es válido.']);
        }
        if (!in_array($estado, ['ACTIVO', 'INACTIVO', 'BLOQUEADO'], true)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Estado de usuario inválido.']);
        }
        if ($clave !== '' && strlen($clave) < 6) {
            jsonResponse(400, ['ok' => false, 'error' => 'La nueva contraseña debe tener al menos 6 caracteres.']);
        }

        $pdo->beginTransaction();
        if ($clave !== '') {
            $stmt = $pdo->prepare(
                'UPDATE usuarios
                 SET nombre = :nombre, apellido = :apellido, usuario = :usuario, correo = :correo, estado = :estado, clave_hash = :clave_hash
                 WHERE id_usuario = :id'
            );
            $stmt->execute([
                ':nombre' => $nombre,
                ':apellido' => $apellido,
                ':usuario' => $usuario,
                ':correo' => $correo,
                ':estado' => $estado,
                ':clave_hash' => password_hash($clave, PASSWORD_BCRYPT),
                ':id' => $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE usuarios
                 SET nombre = :nombre, apellido = :apellido, usuario = :usuario, correo = :correo, estado = :estado
                 WHERE id_usuario = :id'
            );
            $stmt->execute([
                ':nombre' => $nombre,
                ':apellido' => $apellido,
                ':usuario' => $usuario,
                ':correo' => $correo,
                ':estado' => $estado,
                ':id' => $id,
            ]);
        }

        $pdo->prepare('DELETE FROM usuario_roles WHERE id_usuario = :id_usuario')->execute([':id_usuario' => $id]);
        $pdo->prepare('INSERT INTO usuario_roles (id_usuario, id_rol) VALUES (:id_usuario, :id_rol)')
            ->execute([':id_usuario' => $id, ':id_rol' => $idRol]);
        $pdo->commit();

        registrarOperacion($pdo, $adminId, 'ACTUALIZAR_USUARIO', "Usuario actualizado: {$usuario} (ID {$id})", 'EXITOSO');
        jsonResponse(200, ['ok' => true, 'mensaje' => "Usuario {$usuario} actualizado correctamente."]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($data['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(400, ['ok' => false, 'error' => 'ID de usuario inválido.']);
        }
        if ($id === $adminId) {
            jsonResponse(400, ['ok' => false, 'error' => 'No puede eliminar su propio usuario con sesión activa.']);
        }

        $targetStmt = $pdo->prepare('SELECT usuario FROM usuarios WHERE id_usuario = :id');
        $targetStmt->execute([':id' => $id]);
        $target = $targetStmt->fetch();
        if (!$target) {
            jsonResponse(404, ['ok' => false, 'error' => 'Usuario no encontrado.']);
        }

        $pdo->beginTransaction();
        $pdo->prepare('UPDATE historial_operaciones SET id_usuario = NULL WHERE id_usuario = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM usuario_roles WHERE id_usuario = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM usuarios WHERE id_usuario = :id')->execute([':id' => $id]);
        $pdo->commit();

        registrarOperacion($pdo, $adminId, 'ELIMINAR_USUARIO', "Usuario eliminado: {$target['usuario']} (ID {$id})", 'EXITOSO');
        jsonResponse(200, ['ok' => true, 'mensaje' => "Usuario {$target['usuario']} eliminado correctamente."]);
    }

    jsonResponse(405, ['ok' => false, 'error' => 'Método no permitido.']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        jsonResponse(409, ['ok' => false, 'error' => 'El usuario o correo ya existe en la base de datos.']);
    }
    error_log('Error MySQL en usuarios.php: ' . $e->getMessage());
    jsonResponse(500, ['ok' => false, 'error' => 'Error al procesar el usuario en la base de datos.']);
}
