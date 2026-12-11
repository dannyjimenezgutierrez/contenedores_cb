<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$currentUser = requireAuth();
requireRole($currentUser, ['ADMINISTRADOR', 'OPERADOR']);

$method = $_SERVER['REQUEST_METHOD'];
$data = getJsonBody();
$userId = (int) $currentUser['id_usuario'];

try {
    $pdo = getDbConnection();

    if ($method === 'POST') {
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $idAmbiente = (int) ($data['id_ambiente'] ?? 0);
        $ip = trim((string) ($data['direccion_ip'] ?? ''));
        $puerto = (int) ($data['puerto_ssh'] ?? 22);
        $usuarioSsh = trim((string) ($data['usuario_ssh'] ?? ''));
        $metodoAuth = strtoupper(trim((string) ($data['metodo_autenticacion'] ?? 'KEY')));
        $so = trim((string) ($data['sistema_operativo'] ?? ''));
        $estado = strtoupper(trim((string) ($data['estado'] ?? 'ACTIVO')));
        $obs = trim((string) ($data['observaciones'] ?? ''));

        if ($nombre === '' || $idAmbiente <= 0 || $ip === '' || $usuarioSsh === '') {
            jsonResponse(400, ['ok' => false, 'error' => 'Complete nombre, ambiente, IP y usuario SSH.']);
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Dirección IP inválida.']);
        }
        if ($puerto < 1 || $puerto > 65535) {
            jsonResponse(400, ['ok' => false, 'error' => 'Puerto SSH inválido (1-65535).']);
        }
        if (!in_array($metodoAuth, ['KEY', 'PASSWORD', 'AGENT'], true)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Método de autenticación inválido.']);
        }
        if (!in_array($estado, ['ACTIVO', 'INACTIVO', 'MANTENIMIENTO'], true)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Estado de servidor inválido.']);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO servidores
                (id_ambiente, nombre, direccion_ip, puerto_ssh, usuario_ssh, metodo_autenticacion, sistema_operativo, observaciones, estado)
             VALUES
                (:id_ambiente, :nombre, :ip, :puerto, :usuario_ssh, :metodo_auth, :so, :obs, :estado)'
        );
        $stmt->execute([
            ':id_ambiente' => $idAmbiente,
            ':nombre' => $nombre,
            ':ip' => $ip,
            ':puerto' => $puerto,
            ':usuario_ssh' => $usuarioSsh,
            ':metodo_auth' => $metodoAuth,
            ':so' => $so !== '' ? $so : null,
            ':obs' => $obs !== '' ? $obs : null,
            ':estado' => $estado,
        ]);
        $newId = (int) $pdo->lastInsertId();

        registrarOperacion($pdo, $userId, 'CREAR_SERVIDOR', "Servidor creado: {$nombre} ({$ip})", 'EXITOSO', $newId);
        jsonResponse(201, ['ok' => true, 'mensaje' => "Servidor {$nombre} registrado correctamente.", 'id' => $newId]);
    }

    if ($method === 'PUT') {
        $id = (int) ($data['id'] ?? 0);
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $idAmbiente = (int) ($data['id_ambiente'] ?? 0);
        $ip = trim((string) ($data['direccion_ip'] ?? ''));
        $puerto = (int) ($data['puerto_ssh'] ?? 22);
        $usuarioSsh = trim((string) ($data['usuario_ssh'] ?? ''));
        $metodoAuth = strtoupper(trim((string) ($data['metodo_autenticacion'] ?? 'KEY')));
        $so = trim((string) ($data['sistema_operativo'] ?? ''));
        $estado = strtoupper(trim((string) ($data['estado'] ?? 'ACTIVO')));
        $obs = trim((string) ($data['observaciones'] ?? ''));

        if ($id <= 0 || $nombre === '' || $idAmbiente <= 0 || $ip === '' || $usuarioSsh === '') {
            jsonResponse(400, ['ok' => false, 'error' => 'Complete todos los campos requeridos del servidor.']);
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Dirección IP inválida.']);
        }
        if ($puerto < 1 || $puerto > 65535) {
            jsonResponse(400, ['ok' => false, 'error' => 'Puerto SSH inválido (1-65535).']);
        }
        if (!in_array($metodoAuth, ['KEY', 'PASSWORD', 'AGENT'], true)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Método de autenticación inválido.']);
        }
        if (!in_array($estado, ['ACTIVO', 'INACTIVO', 'MANTENIMIENTO'], true)) {
            jsonResponse(400, ['ok' => false, 'error' => 'Estado de servidor inválido.']);
        }

        $stmt = $pdo->prepare(
            'UPDATE servidores
             SET id_ambiente = :id_ambiente, nombre = :nombre, direccion_ip = :ip, puerto_ssh = :puerto,
                 usuario_ssh = :usuario_ssh, metodo_autenticacion = :metodo_auth,
                 sistema_operativo = :so, observaciones = :obs, estado = :estado
             WHERE id_servidor = :id'
        );
        $stmt->execute([
            ':id_ambiente' => $idAmbiente,
            ':nombre' => $nombre,
            ':ip' => $ip,
            ':puerto' => $puerto,
            ':usuario_ssh' => $usuarioSsh,
            ':metodo_auth' => $metodoAuth,
            ':so' => $so !== '' ? $so : null,
            ':obs' => $obs !== '' ? $obs : null,
            ':estado' => $estado,
            ':id' => $id,
        ]);

        registrarOperacion($pdo, $userId, 'ACTUALIZAR_SERVIDOR', "Servidor actualizado: {$nombre} ({$ip})", 'EXITOSO', $id);
        jsonResponse(200, ['ok' => true, 'mensaje' => "Servidor {$nombre} actualizado correctamente."]);
    }

    if ($method === 'DELETE') {
        $id = (int) ($data['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(400, ['ok' => false, 'error' => 'ID de servidor inválido.']);
        }

        $targetStmt = $pdo->prepare('SELECT nombre, direccion_ip FROM servidores WHERE id_servidor = :id');
        $targetStmt->execute([':id' => $id]);
        $target = $targetStmt->fetch();
        if (!$target) {
            jsonResponse(404, ['ok' => false, 'error' => 'Servidor no encontrado.']);
        }

        $pdo->beginTransaction();
        $pdo->prepare('UPDATE historial_operaciones SET id_servidor = NULL WHERE id_servidor = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM servidores WHERE id_servidor = :id')->execute([':id' => $id]);
        $pdo->commit();

        registrarOperacion($pdo, $userId, 'ELIMINAR_SERVIDOR', "Servidor eliminado: {$target['nombre']} ({$target['direccion_ip']})", 'EXITOSO');
        jsonResponse(200, ['ok' => true, 'mensaje' => "Servidor {$target['nombre']} eliminado correctamente."]);
    }

    jsonResponse(405, ['ok' => false, 'error' => 'Método no permitido.']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error MySQL en servidores.php: ' . $e->getMessage());
    jsonResponse(500, ['ok' => false, 'error' => 'No se pudo procesar el servidor (verifique que no tenga motores/contenedores asociados).']);
}
