<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$user = requireAuth();
requireRole($user, ['ADMINISTRADOR', 'OPERADOR']);
$idUsuario = isset($user['id']) ? (int) $user['id'] : (isset($user['id_usuario']) ? (int) $user['id_usuario'] : null);
session_write_close();

const PING_MAX_SERVIDORES = 12;                       // limita el tiempo total de la petición
const PING_STATE_FILE     = 'compass_ping_state.json'; // en la carpeta temporal del sistema

// Destinos fijos (siempre se prueban, no se auditan)
$extras = [
    ['name' => 'Gateway',    'ip' => '10.11.10.1'],
    ['name' => 'DNS Google', 'ip' => '8.8.8.8'],
];

/** Intenta obtener el PDO que define config/database.php */
function obtenerPdo(): ?PDO
{
    foreach (['getPDO', 'getPdo', 'getConnection', 'getDB', 'getDb', 'db', 'conectar', 'connectDB'] as $fn) {
        if (function_exists($fn)) {
            $c = $fn();
            if ($c instanceof PDO) {
                return $c;
            }
        }
    }
    foreach (['pdo', 'conn', 'db'] as $v) {
        if (isset($GLOBALS[$v]) && $GLOBALS[$v] instanceof PDO) {
            return $GLOBALS[$v];
        }
    }
    return null;
}

function pingHost(string $ip): ?float
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return null;
    }
    $out = [];
    @exec('ping -c 1 -W 1 ' . escapeshellarg($ip) . ' 2>&1', $out, $code);
    if ($code === 0 && preg_match('/time[=<]([\d.]+)\s*ms/', implode("\n", $out), $m)) {
        return (float) $m[1];
    }
    return null;
}

function leerEstado(string $file): array
{
    $raw = @file_get_contents($file);
    $d = $raw ? json_decode($raw, true) : null;
    return is_array($d) ? $d : [];
}

$pdo = obtenerPdo();
$targets = [];
$source = 'static';

// Servidores ACTIVOS desde MySQL
if ($pdo instanceof PDO) {
    try {
        $rows = $pdo->query("SELECT * FROM servidores WHERE estado = 'ACTIVO' ORDER BY nombre LIMIT " . PING_MAX_SERVIDORES)
                    ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $id = $r['id_servidor'] ?? $r['id'] ?? null;
            if ($id === null || empty($r['direccion_ip'])) {
                continue;
            }
            $targets[] = [
                'name' => (string) ($r['nombre'] ?? 'Servidor ' . $id),
                'ip'   => (string) $r['direccion_ip'],
                'id'   => (int) $id,
            ];
        }
        $source = 'db';
    } catch (Throwable) {
        // Si la consulta falla, se usan solo los destinos fijos
    }
}

foreach ($extras as $e) {
    $targets[] = $e + ['id' => null];
}

// Ping
$res = [];
foreach ($targets as $t) {
    $ms = pingHost($t['ip']);
    $res[] = [
        'name' => $t['name'],
        'ip'   => $t['ip'],
        'ms'   => $ms,
        'ok'   => $ms !== null,
        'id'   => $t['id'],
    ];
}

// Auditoría SOLO cuando cambia el estado (evita llenar el historial cada 5 s)
if ($pdo instanceof PDO) {
    $stateFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . PING_STATE_FILE;
    $fp = @fopen($stateFile, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        $prev = json_decode((string) stream_get_contents($fp), true);
        $prev = is_array($prev) ? $prev : [];
        $next = [];

        foreach ($res as $h) {
            if ($h['id'] === null) {
                continue;
            }
            $key = (string) $h['id'];
            $next[$key] = $h['ok'];

            if (!array_key_exists($key, $prev) || $prev[$key] === $h['ok']) {
                continue; // primera lectura o sin cambios
            }

            if ($h['ok']) {
                registrarOperacion($pdo, $idUsuario, 'PING_RECUPERADO',
                    "El servidor {$h['name']} ({$h['ip']}) volvió a responder.", 'EXITOSO', $h['id']);
            } else {
                registrarOperacion($pdo, $idUsuario, 'PING_SIN_RESPUESTA',
                    "El servidor {$h['name']} ({$h['ip']}) dejó de responder al ping.", 'ERROR', $h['id']);
            }
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($next));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    if ($fp) {
        fclose($fp);
    }
}

// No exponer ids internos al navegador
foreach ($res as &$h) {
    unset($h['id']);
}
unset($h);

echo json_encode([
    'time'   => date('H:i:s'),
    'source' => $source,
    'hosts'  => $res,
], JSON_UNESCAPED_UNICODE);
