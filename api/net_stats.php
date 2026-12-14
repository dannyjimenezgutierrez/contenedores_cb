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

$rx = 0.0;
$tx = 0.0;

if (PHP_OS_FAMILY === 'Darwin') {
    // netstat -ib: filas "Link#" de interfaces enX (evita contar dos veces)
    $out = (string) shell_exec('export PATH="$PATH:/usr/sbin:/sbin"; netstat -ib 2>/dev/null');
    foreach (explode("\n", $out) as $line) {
        $f = preg_split('/\s+/', trim($line));
        if (!is_array($f) || count($f) < 8) {
            continue;
        }
        if (!preg_match('/^en\d+\*?$/', $f[0]) || strpos($f[2], '<Link#') !== 0) {
            continue;
        }
        $n = count($f);
        // ... Ibytes Opkts Oerrs Obytes Coll
        $rx += (float) $f[$n - 5];
        $tx += (float) $f[$n - 2];
    }
} else {
    $dev = (string) @file_get_contents('/proc/net/dev');
    foreach (explode("\n", $dev) as $line) {
        if (strpos($line, ':') === false) {
            continue;
        }
        [$name, $data] = explode(':', $line, 2);
        $name = trim($name);
        if ($name === 'lo' || preg_match('/^(veth|docker|br-|virbr|cni|flannel)/', $name)) {
            continue;
        }
        $f = preg_split('/\s+/', trim($data));
        if (is_array($f) && count($f) >= 9) {
            $rx += (float) $f[0];
            $tx += (float) $f[8];
        }
    }
}

echo json_encode([
    'rx' => $rx,
    'tx' => $tx,
    'ts' => microtime(true),
]);
