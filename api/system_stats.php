<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';
startSecureSession();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Leer roles ANTES de cerrar la sesión
$roles = is_array($_SESSION['usuario']['roles'] ?? null) ? $_SESSION['usuario']['roles'] : [];
session_write_close();

// Solo ADMINISTRADOR y OPERADOR (quita este bloque si todos pueden verlo)
if (!array_intersect(['ADMINISTRADOR', 'OPERADOR'], $roles)) {
    http_response_code(403);
    echo json_encode(['error' => 'Sin permisos']);
    exit;
}

if (!is_readable('/proc/stat')) {
    http_response_code(501);
    echo json_encode(['error' => 'Solo disponible en Linux']);
    exit;
}

function cpuTimes(): array
{
    $l = explode(' ', preg_replace('/\s+/', ' ', trim(file('/proc/stat')[0])));
    $v = array_map('intval', array_slice($l, 1, 8));
    return [array_sum($v), $v[3] + $v[4]]; // total, idle+iowait
}

[$t1, $i1] = cpuTimes();
usleep(250000);
[$t2, $i2] = cpuTimes();
$dt = max(1, $t2 - $t1);
$cpu = round((1 - (($i2 - $i1) / $dt)) * 100, 1);

$mem = [];
foreach (file('/proc/meminfo') as $line) {
    if (preg_match('/^(\w+):\s+(\d+)/', $line, $m)) {
        $mem[$m[1]] = (int) $m[2];
    }
}
$memTotal  = max(1, $mem['MemTotal'] ?? 1);
$memUsed   = $memTotal - ($mem['MemAvailable'] ?? 0);
$swapTotal = $mem['SwapTotal'] ?? 0;
$swapUsed  = $swapTotal - ($mem['SwapFree'] ?? 0);

$load = sys_getloadavg() ?: [0, 0, 0];
$up   = (int) explode(' ', trim((string) file_get_contents('/proc/uptime')))[0];

// Comandos FIJOS: no reciben ningún parámetro del usuario
$out = [];
@exec('ps -eo pid,user:12,pcpu,pmem,comm --sort=-pcpu --no-headers 2>/dev/null | head -n 10', $out);
$procs = [];
foreach ($out as $row) {
    $p = preg_split('/\s+/', trim($row), 5);
    if (count($p) === 5) {
        $procs[] = [
            'pid'  => (int) $p[0],
            'user' => $p[1],
            'cpu'  => (float) $p[2],
            'mem'  => (float) $p[3],
            'cmd'  => $p[4],
        ];
    }
}
$total = (int) trim((string) @shell_exec('ps -e --no-headers | wc -l'));

echo json_encode([
    'cpu'    => $cpu,
    'mem'    => round($memUsed / $memTotal * 100, 1),
    'swap'   => $swapTotal ? round($swapUsed / $swapTotal * 100, 1) : 0,
    'load'   => array_map(fn($x) => round($x, 2), $load),
    'uptime' => sprintf('%dd %02dh %02dm', intdiv($up, 86400), intdiv($up % 86400, 3600), intdiv($up % 3600, 60)),
    'tasks'  => $total,
    'procs'  => $procs,
]);