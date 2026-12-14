<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
startSecureSession();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

if (!function_exists('shell_exec')) {
    echo json_encode(['error' => 'shell_exec deshabilitado en php.ini']);
    exit;
}

// Edita aquí los destinos a monitorear
$targets = [
    ['name' => 'Gateway',    'ip' => '10.11.10.1'],
    ['name' => 'DNS Google', 'ip' => '8.8.8.8'],
];

function pingHost(string $ip): array
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return ['ok' => false, 'ms' => 0.0];
    }
    $arg = escapeshellarg($ip);
    // Mac: -W en milisegundos / Linux: -W en segundos
    $wait = PHP_OS_FAMILY === 'Darwin' ? '1000' : '1';
    $cmd = 'export PATH="$PATH:/sbin:/usr/sbin"; ping -c 1 -W ' . $wait . ' ' . $arg . ' 2>/dev/null';

    $out = (string) shell_exec($cmd);
    $ok = preg_match('/time[=<]\s*([\d.]+)\s*ms/', $out, $m) === 1;

    return ['ok' => $ok, 'ms' => $ok ? (float) $m[1] : 0.0];
}

$hosts = [];
foreach ($targets as $t) {
    $r = pingHost($t['ip']);
    $hosts[] = [
        'name' => $t['name'],
        'ip'   => $t['ip'],
        'ok'   => $r['ok'],
        'ms'   => $r['ms'],
    ];
}

echo json_encode([
    'time'  => date('H:i:s'),
    'hosts' => $hosts,
]);
