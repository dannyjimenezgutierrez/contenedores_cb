<?php
declare(strict_types=1);

/**
 * COMPASS BANK & TRUST
 * API REST - INVENTARIO DE BASES DE DATOS
 *
 * POST    Crear base de datos.
 * PUT     Editar (si no se envía `clave`, se conserva la actual).
 * DELETE  Eliminar.
 * POST    {accion:"revelar", id}  Devuelve la clave descifrada (queda en auditoría).
 *
 * El listado viaja en api/dashboard.php SIN la clave.
 * Acceso: exclusivo del usuario ROOT.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/vault.php';

$currentUser = requireAuth();

if (!isRoot($currentUser)) {
    jsonResponse(403, ['ok' => false, 'error' => 'El módulo Bases de Datos es exclusivo del usuario ROOT.']);
}

$method = $_SERVER['REQUEST_METHOD'];
$data = getJsonBody();
$userId = (int) $currentUser['id_usuario'];

const BD_ESTADOS = ['ACTIVA', 'INACTIVA', 'MANTENIMIENTO'];

/** Valida y normaliza los campos comunes de crear/editar. */
function leerCamposBase(array $data): array
{
    $f = [
        'id_ambiente' => (int) ($data['id_ambiente'] ?? 0),
        'id_servidor' => (int) ($data['id_servidor'] ?? 0),
        'sistema' => trim((string) ($data['sistema'] ?? '')),
        'nombre' => trim((string) ($data['nombre'] ?? '')),
        'motor' => trim((string) ($data['motor'] ?? '')),
        'version' => trim((string) ($data['version'] ?? '')),
        'direccion_ip' => trim((string) ($data['direccion_ip'] ?? '')),
        'puerto' => (int) ($data['puerto'] ?? 0),
        'usuario_bd' => trim((string) ($data['usuario_bd'] ?? '')),
        'estado' => strtoupper(trim((string) ($data['estado'] ?? 'ACTIVA'))),
        'observaciones' => trim((string) ($data['observaciones'] ?? '')),
    ];

    if ($f['nombre'] === '' || $f['sistema'] === '' || $f['motor'] === '' ||
        $f['direccion_ip'] === '' || $f['usuario_bd'] === '' || $f['id_ambiente'] <= 0) {
        jsonResponse(400, ['ok' => false, 'error' => 'Complete sistema, ambiente, nombre, motor, IP y usuario.']);
    }
    $esIp = filter_var($f['direccion_ip'], FILTER_VALIDATE_IP) !== false;
    // Algo que parece IPv4 (solo dígitos y puntos) debe ser una IP válida; lo demás puede ser un host.
    $pareceIp = preg_match('/^[0-9.]+$/', $f['direccion_ip']) === 1;
    $esHost = !$pareceIp && filter_var($f['direccion_ip'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    if (!$esIp && !$esHost) {
        jsonResponse(400, ['ok' => false, 'error' => 'Dirección IP o host inválido.']);
    }
    if ($f['puerto'] < 1 || $f['puerto'] > 65535) {
        jsonResponse(400, ['ok' => false, 'error' => 'Puerto inválido (1-65535).']);
    }
    if (!in_array($f['estado'], BD_ESTADOS, true)) {
        jsonResponse(400, ['ok' => false, 'error' => 'Estado inválido.']);
    }
    if (mb_strlen($f['nombre']) > 100 || mb_strlen($f['sistema']) > 100 || mb_strlen($f['motor']) > 50 ||
        mb_strlen($f['version']) > 50 || mb_strlen($f['usuario_bd']) > 100) {
        jsonResponse(400, ['ok' => false, 'error' => 'Algún campo excede la longitud permitida.']);
    }

    return $f;
}

function paramsBase(array $f): array
{
    return [
        ':id_ambiente' => $f['id_ambiente'],
        ':id_servidor' => $f['id_servidor'] > 0 ? $f['id_servidor'] : null,
        ':sistema' => $f['sistema'],
        ':nombre' => $f['nombre'],
        ':motor' => $f['motor'],
        ':version' => $f['version'] !== '' ? $f['version'] : null,
        ':ip' => $f['direccion_ip'],
        ':puerto' => $f['puerto'],
        ':usuario' => $f['usuario_bd'],
        ':estado' => $f['estado'],
        ':obs' => $f['observaciones'] !== '' ? $f['observaciones'] : null,
    ];
}

try {
    $pdo = getDbConnection();

    // ── REVELAR CLAVE ───────────────────────────────────────────
    if ($method === 'POST' && ($data['accion'] ?? '') === 'revelar') {
        $id = (int) ($data['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT nombre, direccion_ip, id_servidor, clave_cifrada FROM bases_datos WHERE id_base = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(404, ['ok' => false, 'error' => 'Base de datos no encontrada.']);
        }
        if (empty($row['clave_cifrada'])) {
            jsonResponse(404, ['ok' => false, 'error' => 'Esta base de datos no tiene clave registrada.']);
        }

        $clave = vaultDecrypt((string) $row['clave_cifrada']);
        registrarOperacion($pdo, $userId, 'REVELAR_CLAVE_BD', "Clave consultada: {$row['nombre']} ({$row['direccion_ip']})", 'EXITOSO', $row['id_servidor'] !== null ? (int) $row['id_servidor'] : null);

        header('Cache-Control: no-store');
        jsonResponse(200, ['ok' => true, 'clave' => $clave]);
    }

    // ── CREAR ───────────────────────────────────────────────────
    if ($method === 'POST') {
        $f = leerCamposBase($data);
        $clave = (string) ($data['clave'] ?? '');

        $stmt = $pdo->prepare(
            'INSERT INTO bases_datos
                (id_ambiente, id_servidor, sistema, nombre, motor, version, direccion_ip, puerto, usuario_bd, clave_cifrada, estado, observaciones)
             VALUES
                (:id_ambiente, :id_servidor, :sistema, :nombre, :motor, :version, :ip, :puerto, :usuario, :clave, :estado, :obs)'
        );
        $stmt->execute(paramsBase($f) + [':clave' => $clave !== '' ? vaultEncrypt($clave) : null]);
        $newId = (int) $pdo->lastInsertId();

        registrarOperacion($pdo, $userId, 'CREAR_BASE_DATOS', "Base de datos creada: {$f['nombre']} [{$f['motor']}] ({$f['direccion_ip']}:{$f['puerto']})", 'EXITOSO', $f['id_servidor'] > 0 ? $f['id_servidor'] : null);
        jsonResponse(201, ['ok' => true, 'mensaje' => "Base de datos {$f['nombre']} registrada correctamente.", 'id' => $newId]);
    }

    // ── EDITAR ──────────────────────────────────────────────────
    if ($method === 'PUT') {
        $id = (int) ($data['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(400, ['ok' => false, 'error' => 'ID de base de datos inválido.']);
        }
        $f = leerCamposBase($data);
        $clave = (string) ($data['clave'] ?? '');

        $sql = 'UPDATE bases_datos
                SET id_ambiente = :id_ambiente, id_servidor = :id_servidor, sistema = :sistema, nombre = :nombre,
                    motor = :motor, version = :version, direccion_ip = :ip, puerto = :puerto,
                    usuario_bd = :usuario, estado = :estado, observaciones = :obs'
             . ($clave !== '' ? ', clave_cifrada = :clave' : '')
             . ' WHERE id_base = :id';

        $params = paramsBase($f) + [':id' => $id];
        if ($clave !== '') {
            $params[':clave'] = vaultEncrypt($clave);
        }
        $pdo->prepare($sql)->execute($params);

        $detalle = $clave !== '' ? ' (clave actualizada)' : '';
        registrarOperacion($pdo, $userId, 'ACTUALIZAR_BASE_DATOS', "Base de datos actualizada: {$f['nombre']} [{$f['motor']}] ({$f['direccion_ip']}:{$f['puerto']}){$detalle}", 'EXITOSO', $f['id_servidor'] > 0 ? $f['id_servidor'] : null);
        jsonResponse(200, ['ok' => true, 'mensaje' => "Base de datos {$f['nombre']} actualizada correctamente."]);
    }

    // ── ELIMINAR ────────────────────────────────────────────────
    if ($method === 'DELETE') {
        $id = (int) ($data['id'] ?? $_GET['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT nombre, direccion_ip, puerto FROM bases_datos WHERE id_base = :id');
        $stmt->execute([':id' => $id]);
        $target = $stmt->fetch();

        if (!$target) {
            jsonResponse(404, ['ok' => false, 'error' => 'Base de datos no encontrada.']);
        }

        $pdo->prepare('DELETE FROM bases_datos WHERE id_base = :id')->execute([':id' => $id]);

        registrarOperacion($pdo, $userId, 'ELIMINAR_BASE_DATOS', "Base de datos eliminada: {$target['nombre']} ({$target['direccion_ip']}:{$target['puerto']})", 'EXITOSO');
        jsonResponse(200, ['ok' => true, 'mensaje' => "Base de datos {$target['nombre']} eliminada correctamente."]);
    }

    jsonResponse(405, ['ok' => false, 'error' => 'Método no permitido.']);
} catch (PDOException $e) {
    $dup = ($e->errorInfo[1] ?? 0) === 1062;
    error_log('Error MySQL en bases_datos.php: ' . $e->getMessage());
    jsonResponse($dup ? 409 : 500, [
        'ok' => false,
        'error' => $dup
            ? 'Ya existe una base de datos con ese nombre en esa IP y puerto.'
            : 'No se pudo procesar la base de datos (¿se ejecutó la migración SQL?).',
    ]);
} catch (RuntimeException $e) {
    // Errores de cifrado (llave ausente, dato alterado): mensajes propios, sin detalles de SQL.
    error_log('Error de cifrado en bases_datos.php: ' . $e->getMessage());
    jsonResponse(500, ['ok' => false, 'error' => $e->getMessage()]);
}
