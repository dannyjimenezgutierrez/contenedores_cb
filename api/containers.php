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
    echo json_encode(['error' => 'shell_exec deshabilitado en php.ini', 'containers' => []]);
    exit;
}

function sh(string $cmd): string
{
    return trim((string) shell_exec(
        'export PATH="$PATH:/usr/local/bin:/opt/homebrew/bin:/usr/sbin:/sbin"; ' . $cmd . ' 2>/dev/null'
    ));
}

function jsonRows(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return [];
    }
    $all = json_decode($raw, true);
    if (is_array($all) && isset($all[0])) {          // formato arreglo (podman)
        return $all;
    }
    $rows = [];
    foreach (explode("\n", $raw) as $line) {          // un JSON por línea (docker)
        $j = json_decode($line, true);
        if (is_array($j)) {
            $rows[] = $j;
        }
    }
    return $rows;
}

function pct($v): float
{
    return (float) str_replace(['%', ','], ['', '.'], (string) $v);
}

$bin = '';
foreach (['docker', 'podman'] as $candidate) {
    if (sh("command -v $candidate") !== '') {
        $bin = $candidate;
        break;
    }
}

if ($bin === '') {
    echo json_encode(['error' => 'Docker/Podman no encontrado', 'containers' => []]);
    exit;
}

$psRows = jsonRows(sh($bin . " ps -a --format '{{json .}}'"));
if (!$psRows && sh($bin . ' info') === '') {
    echo json_encode(['error' => $bin . ' no responde (¿daemon apagado?)', 'containers' => []]);
    exit;
}

// Estadísticas de los contenedores en ejecución
$stats = [];
foreach (jsonRows(sh($bin . " stats --no-stream --format '{{json .}}'")) as $s) {
    $n = $s['Name'] ?? ($s['name'] ?? '');
    if ($n !== '') {
        $stats[$n] = [
            'cpu' => pct($s['CPUPerc'] ?? 0),
            'mem' => pct($s['MemPerc'] ?? 0),
        ];
    }
}

$list = [];
foreach ($psRows as $c) {
    $name = $c['Names'] ?? ($c['Name'] ?? '');
    if (is_array($name)) {
        $name = $name[0] ?? '';
    }
    $name = ltrim((string) $name, '/');
    $state = strtolower((string) ($c['State'] ?? 'unknown'));

    $list[] = [
        'name'  => $name,
        'image' => (string) ($c['Image'] ?? ''),
        'state' => $state,
        'cpu'   => $stats[$name]['cpu'] ?? 0.0,
        'mem'   => $stats[$name]['mem'] ?? 0.0,
    ];
}

// Primero los que están corriendo, luego por CPU
usort($list, function ($a, $b) {
    $ra = $a['state'] === 'running' ? 0 : 1;
    $rb = $b['state'] === 'running' ? 0 : 1;
    return $ra <=> $rb ?: $b['cpu'] <=> $a['cpu'];
});

echo json_encode([
    'engine'     => $bin,
    'total'      => count($list),
    'running'    => count(array_filter($list, fn($c) => $c['state'] === 'running')),
    'containers' => array_slice($list, 0, 20),
]);
