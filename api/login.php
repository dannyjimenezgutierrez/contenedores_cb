<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, [
        'ok' => false,
        'error' => 'Método no permitido.',
    ]);
}

startSecureSession();

$data = getJsonBody();
$identificador = trim((string) ($data['usuario'] ?? ''));
$clave = (string) ($data['clave'] ?? '');

if ($identificador === '') {
    jsonResponse(400, [
        'ok' => false,
        'field' => 'user',
        'error' => 'Ingrese su nombre de usuario o correo.',
    ]);
}

if ($clave === '') {
    jsonResponse(400, [
        'ok' => false,
        'field' => 'pass',
        'error' => 'Ingrese su contraseña.',
    ]);
}

try {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare(
        'SELECT id_usuario, nombre, apellido, usuario, correo, clave_hash, estado
         FROM usuarios
         WHERE usuario = :usuario OR correo = :correo
         LIMIT 1'
    );
    $stmt->execute([
        ':usuario' => $identificador,
        ':correo' => $identificador,
    ]);
    $user = $stmt->fetch();

    if (!$user) {
        registrarOperacion($pdo, null, 'LOGIN', "Intento fallido para usuario: {$identificador}", 'RECHAZADO');
        jsonResponse(401, [
            'ok' => false,
            'field' => 'user',
            'error' => 'Usuario o contraseña incorrectos.',
        ]);
    }

    $idUsuario = (int) $user['id_usuario'];

    if ($user['estado'] !== 'ACTIVO') {
        $estadoTexto = strtolower((string) $user['estado']);
        registrarOperacion($pdo, $idUsuario, 'LOGIN', "Acceso rechazado: cuenta en estado {$user['estado']}", 'RECHAZADO');
        jsonResponse(403, [
            'ok' => false,
            'field' => 'user',
            'error' => "Cuenta en estado {$estadoTexto}. Contacte al administrador.",
        ]);
    }

    $claveHash = (string) $user['clave_hash'];
    if (str_starts_with($claveHash, '$2y$10$REEMPLAZAR_HASH_')) {
        registrarOperacion($pdo, $idUsuario, 'LOGIN', 'Intento de acceso con hash placeholder sin configurar', 'RECHAZADO');
        jsonResponse(401, [
            'ok' => false,
            'field' => 'pass',
            'error' => 'La contraseña en base de datos aún tiene un hash de ejemplo sin configurar.',
        ]);
    }

    if (!password_verify($clave, $claveHash)) {
        registrarOperacion($pdo, $idUsuario, 'LOGIN', 'Contraseña incorrecta', 'RECHAZADO');
        jsonResponse(401, [
            'ok' => false,
            'field' => 'pass',
            'error' => 'Usuario o contraseña incorrectos.',
        ]);
    }

    $rolesStmt = $pdo->prepare(
        'SELECT r.nombre
         FROM usuario_roles ur
         INNER JOIN roles r ON r.id_rol = ur.id_rol
         WHERE ur.id_usuario = :id_usuario AND r.estado = 1'
    );
    $rolesStmt->execute([':id_usuario' => $idUsuario]);
    $roles = array_column($rolesStmt->fetchAll(), 'nombre');

    if ($roles === []) {
        registrarOperacion($pdo, $idUsuario, 'LOGIN', 'Usuario sin rol activo asignado', 'RECHAZADO');
        jsonResponse(403, [
            'ok' => false,
            'field' => 'user',
            'error' => 'El usuario no tiene un rol activo asignado.',
        ]);
    }

    $updateStmt = $pdo->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = :id_usuario');
    $updateStmt->execute([':id_usuario' => $idUsuario]);

    registrarOperacion($pdo, $idUsuario, 'LOGIN', 'Inicio de sesión exitoso', 'EXITOSO');

    session_regenerate_id(true);
    $_SESSION['usuario'] = [
        'id_usuario' => $idUsuario,
        'usuario' => $user['usuario'],
        'nombre' => $user['nombre'],
        'apellido' => $user['apellido'],
        'correo' => $user['correo'],
        'roles' => $roles,
    ];

    jsonResponse(200, [
        'ok' => true,
        'mensaje' => 'Acceso concedido',
        'redirect' => '../Principal/index.php',
        'usuario' => $_SESSION['usuario'],
    ]);
} catch (PDOException $e) {
    error_log('Error MySQL en login.php: ' . $e->getMessage());
    jsonResponse(500, [
        'ok' => false,
        'error' => 'No se pudo conectar con la base de datos.',
    ]);
}
