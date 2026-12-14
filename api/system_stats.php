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

function sh(string $cmd): string
{
    return trim((string) shell_exec(
        'export PATH="$PATH:/usr/sbin:/sbin:/usr/local/bin:/opt/homebrew/bin"; ' . $cmd . ' 2>/dev/null'
    ));
}

$isMac = PHP_OS_FAMILY === 'Darwin';
$cpu = 0.0;
$mem = 0.0;
$swap = 0.0;
$uptime = '--';

if ($isMac) {
    // CPU (2 muestras; la primera de top en Mac no es confiable)
    $line = sh('top -l 2 -n 0 -s 1 | grep "CPU usage" | tail -1');
    if (preg_match('/([\d.]+)% idle/', $line, $m)) {
        $cpu = round(100 - (float) $m[1], 1);
    }

    // Memoria
    $total = (float) sh('sysctl -n hw.memsize');
    $vm = sh('vm_stat');
    $page = preg_match('/page size of (\d+) bytes/', $vm, $ps) ? (float) $ps[1] : 16384.0;
    $pages = function (string $k) use ($vm): float {
        return preg_match('/' . $k . ':\s+(\d+)\./', $vm, $m) ? (float) $m[1] : 0.0;
    };
    $used = ($pages('Pages active') + $pages('Pages wired down') + $pages('Pages occupied by compressor')) * $page;
    $mem = $total > 0 ? round($used / $total * 100, 1) : 0.0;

    // Swap
    $sw = sh('sysctl -n vm.swapusage');
    if (preg_match('/total = ([\d.]+)M\s+used = ([\d.]+)M/', $sw, $m) && (float) $m[1] > 0) {
        $swap = round((float) $m[2] / (float) $m[1] * 100, 1);
    }

    // Uptime
    $up = sh('uptime');
    $uptime = preg_match('/up (.*?),\s+\d+ users?/', $up, $m) ? trim($m[1]) : '--';

    $psOut = sh('ps -Aro pid,user,%cpu,%mem,comm | head -n 11');
} else {
    // CPU
    $line = sh('top -bn2 -d0.5 | grep "Cpu(s)" | tail -1');
    if (preg_match('/([\d.,]+)\s*id/', $line, $m)) {
        $cpu = round(100 - (float) str_replace(',', '.', $m[1]), 1);
    }

    // Memoria y swap
    $mi = (string) @file_get_contents('/proc/meminfo');
    $kb = function (string $k) use ($mi): float {
        return preg_match('/' . $k . ':\s+(\d+)/', $mi, $m) ? (float) $m[1] : 0.0;
    };
    $mt = $kb('MemTotal');
    $mem = $mt > 0 ? round(($mt - $kb('MemAvailable')) / $mt * 100, 1) : 0.0;
    $st = $kb('SwapTotal');
    $swap = $st > 0 ? round(($st - $kb('SwapFree')) / $st * 100, 1) : 0.0;

    $uptime = str_replace('up ', '', sh('uptime -p'));
    $psOut = sh('ps -eo pid,user,%cpu,%mem,comm --sort=-%cpu | head -n 11');
}

// Procesos
$procs = [];
foreach (array_slice(explode("\n", $psOut), 1) as $row) {
    $p = preg_split('/\s+/', trim($row), 5);
    if (is_array($p) && count($p) === 5) {
        $procs[] = [
            'pid'  => $p[0],
            'user' => $p[1],
            'cpu'  => (float) $p[2],
            'mem'  => (float) $p[3],
            'cmd'  => basename($p[4]),
        ];
    }
}

$load = function_exists('sys_getloadavg') ? (sys_getloadavg() ?: [0, 0, 0]) : [0, 0, 0];

echo json_encode([
    'cpu'    => $cpu,
    'mem'    => $mem,
    'swap'   => $swap,
    'uptime' => $uptime,
    'load'   => array_map(fn($v) => number_format((float) $v, 2), $load),
    'tasks'  => max(0, (int) sh('ps -A | wc -l') - 1),
    'procs'  => $procs,
]);
